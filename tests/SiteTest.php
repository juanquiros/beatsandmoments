<?php

namespace App\Tests;

use App\Entity\ContactMessage;
use App\Entity\EventHighlight;
use App\Entity\ServiceItem;
use App\Entity\Testimonial;
use App\Entity\User;
use App\Entity\Visit;
use App\Service\SettingsProvider;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class SiteTest extends WebTestCase
{
    private const ORIGIN = 'http://localhost';
    private const PASSWORD = 'clave-solo-de-test';

    private KernelBrowser $client;
    private EntityManagerInterface $em;

    /** @var list<string> */
    private array $uploads = [];

    /** La base se arma con las migraciones reales, así también quedan probadas. */
    public static function setUpBeforeClass(): void
    {
        $application = new Application(static::bootKernel());
        $application->setAutoExit(false);

        foreach ([
            ['command' => 'doctrine:database:drop', '--force' => true, '--if-exists' => true],
            ['command' => 'doctrine:database:create'],
            ['command' => 'doctrine:migrations:migrate'],
            ['command' => 'doctrine:schema:validate'],
        ] as $command) {
            $input = new ArrayInput($command);
            $input->setInteractive(false);
            $output = new BufferedOutput();
            if ($application->run($input, $output) !== 0) {
                throw new \RuntimeException($command['command'] . ': ' . $output->fetch());
            }
        }

        static::ensureKernelShutdown();
    }

    protected function setUp(): void
    {
        $this->client = static::createClient([], ['HTTP_USER_AGENT' => 'Mozilla/5.0']);
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        foreach (['contact_message', 'dynamic_section', 'event_highlight', 'service_item', 'site_settings', 'team_member', 'testimonial', 'users', 'visit'] as $table) {
            $this->em->getConnection()->executeStatement('DELETE FROM ' . $table);
        }

        static::getContainer()->get('cache.rate_limiter')->clear();
    }

    protected function tearDown(): void
    {
        foreach ($this->uploads as $path) {
            @unlink(dirname(__DIR__) . '/public' . $path);
        }

        parent::tearDown();
    }

    public function testLandingWorksWithoutContentAndDoesNotInventIt(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, 'h1');
        self::assertSelectorNotExists('#testimonios');
        self::assertSelectorNotExists('a.wa');
        self::assertSame(0, $this->em->getRepository(Testimonial::class)->count());
    }

    #[DataProvider('hostileSources')]
    public function testVisitSourceNeverBreaksThePage(string $query): void
    {
        $this->client->request('GET', '/?' . $query);

        self::assertResponseIsSuccessful();
        self::assertSame(1, $this->em->getRepository(Visit::class)->count());
    }

    public static function hostileSources(): iterable
    {
        yield 'muy largo' => ['utm_source=' . str_repeat('a', 500)];
        yield 'arreglo' => ['utm_source[]=x'];
        yield 'utf-8 inválido' => ['utm_source=%ff%fe'];
        yield 'emoji' => ['utm_source=' . rawurlencode(str_repeat('🎧', 200))];
    }

    public function testContactMessageIsStoredAndMailed(): void
    {
        $this->sendContact();

        self::assertResponseRedirects('/contacto/confirmacion');
        self::assertEmailCount(1);
        self::assertEmailAddressContains(self::getMailerMessage(), 'Reply-To', 'ana@example.com');
        self::assertTrue($this->em->getRepository(ContactMessage::class)->findOneBy([])->isEmailSent());
    }

    #[DataProvider('invalidContacts')]
    public function testInvalidContactShowsErrorsInsteadOfFailing(array $data): void
    {
        $this->sendContact($data);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('.alert.error li');
        self::assertSame(0, $this->em->getRepository(ContactMessage::class)->count());
    }

    public static function invalidContacts(): iterable
    {
        yield 'sin nombre' => [['name' => '']];
        yield 'nombre largo' => [['name' => str_repeat('a', 121)]];
        yield 'correo inválido' => [['email' => 'a@b']];
        yield 'fecha larga' => [['eventDate' => str_repeat('1', 121)]];
        yield 'mensaje largo' => [['message' => str_repeat('a', 5001)]];
    }

    public function testContactFromAnotherSiteIsRejected(): void
    {
        $this->sendContact([], 'https://otro.example');

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->em->getRepository(ContactMessage::class)->count());
    }

    public function testHoneypotDiscardsBots(): void
    {
        $this->sendContact(['website' => 'spam']);

        self::assertResponseRedirects('/contacto/confirmacion');
        self::assertSame(0, $this->em->getRepository(ContactMessage::class)->count());
    }

    public function testContactIsRateLimited(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $this->sendContact();
            self::assertResponseRedirects();
        }

        $this->sendContact();
        self::assertResponseStatusCodeSame(429);
        self::assertSame(5, $this->em->getRepository(ContactMessage::class)->count());
    }

    public function testLoginIsThrottled(): void
    {
        $this->createAdmin();

        for ($i = 0; $i < 5; ++$i) {
            $this->login('incorrecta');
        }
        $this->login(self::PASSWORD);

        $this->client->request('GET', '/admin');
        self::assertResponseRedirects('/admin/login');
    }

    public function testAdminCanLogIn(): void
    {
        $this->createAdmin();
        $this->login(self::PASSWORD);
        self::assertResponseRedirects('/admin');

        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    public function testLoginErrorIsInSpanish(): void
    {
        $this->login('incorrecta');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash-error', 'Credenciales');
    }

    #[DataProvider('adminPages')]
    public function testAdminPagesNeedLoginAndRender(string $path): void
    {
        $this->client->request('GET', $path);
        self::assertResponseRedirects('/admin/login');

        $this->client->loginUser($this->createAdmin());
        $crawler = $this->client->request('GET', $path);
        self::assertResponseIsSuccessful();
        self::assertCount($crawler->filter('form[method=post]')->count(), $crawler->filter('form[method=post] input[name=_csrf_token]'));
    }

    public static function adminPages(): iterable
    {
        foreach (['', '/visits', '/settings', '/mensajes', '/contenido', '/contenido/servicios', '/contenido/testimonios', '/contenido/eventos', '/contenido/team', '/contenido/secciones'] as $page) {
            yield '/admin' . $page => ['/admin' . $page];
        }
    }

    public function testAdminChangesFromAnotherSiteAreRejected(): void
    {
        $this->client->loginUser($this->createAdmin());
        $this->postSettings(['title' => 'Hackeado'], [], 'https://otro.example');

        self::assertNotSame('Hackeado', $this->settings()->getTitle());
    }

    public function testPhpFileCannotBeUploadedAsLogo(): void
    {
        $this->client->loginUser($this->createAdmin());
        $before = glob(dirname(__DIR__) . '/public/uploads/*');

        // PNG real con código PHP pegado al final y nombre .php
        $polyglot = $this->tempFile($this->png(10, 10) . '<?php echo 1;');
        $this->postSettings([], ['logo' => new UploadedFile($polyglot, 'logo.php', 'image/png', null, true)]);
        self::assertResponseRedirects('/admin/settings');
        $settings = $this->settings();
        array_push($this->uploads, $settings->getLogoPath(), $settings->getFaviconPath());
        self::assertMatchesRegularExpression('~^/uploads/logo-[0-9a-f]{24}\.png$~', $settings->getLogoPath());
        self::assertStringNotContainsString('<?php', file_get_contents(dirname(__DIR__) . '/public' . $settings->getLogoPath()));

        $script = $this->tempFile('<?php echo 1;');
        $this->postSettings([], ['logo' => new UploadedFile($script, 'x.php', 'image/png', null, true)]);
        self::assertResponseStatusCodeSame(422);
        self::assertCount(count($before) + 2, glob(dirname(__DIR__) . '/public/uploads/*'));
    }

    public function testPhonePhotoKeepsItsOrientation(): void
    {
        if (!\function_exists('exif_read_data')) {
            self::markTestSkipped('Requiere la extensión exif.');
        }

        ob_start();
        imagejpeg(imagecreatetruecolor(40, 20));
        $jpeg = (string) ob_get_clean();
        // Bloque EXIF mínimo con Orientation = 6 (girar 90° a la derecha)
        $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0\x06\0\0\0\0\0\0";
        $photo = $this->tempFile("\xFF\xD8\xFF\xE1" . pack('n', \strlen($exif) + 2) . $exif . substr($jpeg, 2));

        $this->client->loginUser($this->createAdmin());
        $this->postSettings([], ['overlay_image' => new UploadedFile($photo, 'a.jpg', null, null, true)]);
        $this->uploads[] = $path = $this->settings()->getOverlayImagePath();

        self::assertSame([20, 40], \array_slice(getimagesize(dirname(__DIR__) . '/public' . $path), 0, 2));
    }

    public function testLandingRendersWithUploadedImages(): void
    {
        $this->client->loginUser($this->createAdmin());
        $image = $this->tempFile($this->png(400, 300));
        $this->postSettings([], ['overlay_image' => new UploadedFile($image, 'a.png', null, null, true)]);
        $image = $this->tempFile($this->png(400, 300));
        $this->postSettings([], ['meta_image' => new UploadedFile($image, 'a.png', null, null, true)]);
        $settings = $this->settings();
        array_push($this->uploads, $settings->getOverlayImagePath(), $settings->getMetaImagePath());

        $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('/media/cache/', (string) $this->client->getResponse()->getContent());
    }

    public function testLandingShowsLoadedContent(): void
    {
        $command = (new Application(static::$kernel))->find('app:load-landing-content');
        (new CommandTester($command))->execute([], ['interactive' => false]);
        foreach ($this->em->getRepository(ServiceItem::class)->findAll() as $service) {
            $this->uploads[] = $service->getImagePath();
            self::assertFileExists(dirname(__DIR__) . '/public' . $service->getImagePath());
        }

        $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(4, '.cards a img');
        self::assertSelectorCount(6, '.big a');
        self::assertSelectorCount(26, '.tags a');
        self::assertSelectorCount(34, '#tipo option');
        self::assertSelectorCount(2, 'video');
        self::assertSelectorExists('a.wa[href^="https://wa.me/5491165844805?text="]');
        self::assertSelectorTextContains('.logo', 'Beats DJs');
        self::assertSelectorTextContains('.dat', '11 6584-4805');
        self::assertSelectorTextContains('.dat', '@beatsdjs.ar');
    }

    public function testLandingWorksWithoutBrandData(): void
    {
        $this->client->request('GET', '/');
        self::assertSelectorTextContains('.logo', 'Beats and Moments');
        self::assertStringNotContainsString('sonidoeiluminacion.com.ar', $this->client->getResponse()->getContent());
        self::assertStringNotContainsString('Arenales', $this->client->getResponse()->getContent());
        self::assertStringNotContainsString('%direccion%', $this->client->getResponse()->getContent());
    }

    public function testServicesAndEventsAreEditable(): void
    {
        $this->client->loginUser($this->createAdmin());
        $post = fn (string $page, array $data, array $files = []) => $this->client->request('POST', '/admin/contenido/' . $page, $data + ['_csrf_token' => 'csrf-token'], $files, ['HTTP_ORIGIN' => self::ORIGIN]);

        $post('servicios', ['action' => 'add_service', 'service_title' => 'Humo', 'service_description' => 'x', 'service_url' => 'javascript:alert(1)']);
        self::assertSame(0, $this->em->getRepository(ServiceItem::class)->count());

        $photo = new UploadedFile($this->tempFile($this->png(30, 40)), 'a.png', null, null, true);
        $post('servicios', ['action' => 'add_service', 'service_title' => 'Humo', 'service_description' => 'x', 'service_url' => 'https://example.com/'], ['service_image' => $photo]);
        $this->em->clear();
        $service = $this->em->getRepository(ServiceItem::class)->findOneBy([]);
        $this->uploads[] = $path = $service->getImagePath();
        self::assertNotNull($path);

        $post('servicios', ['action' => 'edit_service', 'service_id' => $service->getId(), 'service_title' => 'Humo bajo', 'service_description' => 'x', 'service_url' => '']);
        $this->em->clear();
        $service = $this->em->getRepository(ServiceItem::class)->findOneBy([]);
        self::assertSame(['Humo bajo', $path, null], [$service->getTitle(), $service->getImagePath(), $service->getUrl()]);

        $post('eventos', ['action' => 'add_event', 'event_name' => 'Peñas', 'event_detail' => '', 'event_url' => '']);
        self::assertSame(1, $this->em->getRepository(EventHighlight::class)->count());
        $this->client->request('GET', '/');
        self::assertSelectorTextSame('.tags a', 'Peñas');
    }

    public function testSettingsRejectUnsafeLinks(): void
    {
        $this->client->loginUser($this->createAdmin());
        $this->postSettings(['instagram_url' => 'javascript:alert(1)', 'title' => 'No guardar']);

        self::assertResponseStatusCodeSame(422);
        self::assertNotSame('No guardar', $this->settings()->getTitle());
    }

    public function testOutlookWithoutCredentialsExplainsWhatIsMissing(): void
    {
        $this->client->loginUser($this->createAdmin());
        $this->client->request('GET', '/admin/settings/outlook/connect');
        self::assertResponseRedirects('/admin/settings');

        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'OUTLOOK_CLIENT_ID');
    }

    public function testLegalTextIsFormattedAndSanitized(): void
    {
        $settings = $this->settings();
        $settings->setPrivacyPolicy('<p>Hola <strong>mundo</strong></p><script>alert(1)</script><a href="javascript:x" onclick="y">z</a>');
        $settings->setTermsOfService("Uno & dos\nTres");
        $this->em->flush();

        $this->client->request('GET', '/politica-privacidad');
        self::assertSelectorTextSame('.policy-content strong', 'mundo');
        self::assertSelectorNotExists('.policy-content script, .policy-content [onclick], .policy-content [href^="javascript"]');

        $this->client->request('GET', '/terminos');
        self::assertSelectorExists('.policy-content br');
        self::assertSelectorTextContains('.policy-content', 'Uno & dos');
    }

    public function testPasswordResetStoresOnlyTheHash(): void
    {
        $user = $this->createAdmin();
        $this->client->request('POST', '/admin/forgot-password', ['email' => $user->getEmail(), '_csrf_token' => 'csrf-token'], [], ['HTTP_ORIGIN' => self::ORIGIN]);
        self::assertResponseRedirects('/admin/forgot-password/confirm');
        self::assertEmailCount(1);

        preg_match('~/admin/reset-password/([0-9a-f]{64})~', self::getMailerMessage()->getHtmlBody(), $match);
        $this->em->clear();
        $stored = $this->em->getRepository(User::class)->findOneBy([])->getResetToken();
        self::assertSame(hash('sha256', $match[1]), $stored);

        $this->client->request('GET', '/admin/reset-password/' . $stored);
        self::assertResponseRedirects('/admin/forgot-password');

        $new = 'otra-clave-de-test';
        $this->client->request('POST', '/admin/reset-password/' . $match[1], ['password' => $new, 'confirm' => $new, '_csrf_token' => 'csrf-token'], [], ['HTTP_ORIGIN' => self::ORIGIN]);
        self::assertResponseRedirects('/admin/login');
        $this->login($new);
        $this->client->request('GET', '/admin');
        self::assertResponseIsSuccessful();
    }

    public function testUrlsAreHttpsBehindTheProxy(): void
    {
        $this->client->request('GET', '/sitemap.xml', [], [], ['HTTP_HOST' => 'beatsandmoments.com.ar', 'HTTP_X_FORWARDED_PROTO' => 'https', 'REMOTE_ADDR' => '127.0.0.1']);

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('https://beatsandmoments.com.ar/', (string) $this->client->getResponse()->getContent());

        $this->client->request('GET', '/robots.txt');
        self::assertResponseIsSuccessful();
    }

    private function sendContact(array $data = [], string $origin = self::ORIGIN): void
    {
        $this->client->request('POST', '/', $data + [
            'name' => 'Ana', 'email' => 'ana@example.com', 'eventDate' => '', 'message' => 'Hola', '_csrf_token' => 'csrf-token',
        ], [], ['HTTP_ORIGIN' => $origin]);
    }

    private function postSettings(array $data, array $files = [], string $origin = self::ORIGIN): void
    {
        $this->client->request('POST', '/admin/settings', $data + ['title' => 'Sitio', '_csrf_token' => 'csrf-token'], $files, ['HTTP_ORIGIN' => $origin]);
    }

    private function login(string $password): void
    {
        $this->client->request('POST', '/admin/login', ['email' => 'admin@example.com', 'password' => $password, '_csrf_token' => 'csrf-token'], [], ['HTTP_ORIGIN' => self::ORIGIN]);
    }

    private function createAdmin(): User
    {
        $user = (new User())->setEmail('admin@example.com')->setRoles(['ROLE_ADMIN']);
        $user->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, self::PASSWORD));
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function settings(): \App\Entity\SiteSettings
    {
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->clear();

        return static::getContainer()->get(SettingsProvider::class)->getSettings();
    }

    private function png(int $width, int $height): string
    {
        ob_start();
        imagepng(imagecreatetruecolor($width, $height));

        return (string) ob_get_clean();
    }

    private function tempFile(string $content): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'bm');
        file_put_contents($path, $content);

        return $path;
    }
}
