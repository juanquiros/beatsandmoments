<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class SeoController extends AbstractController
{
    #[Route('/robots.txt', name: 'app_robots', methods: ['GET'])]
    public function robots(): Response
    {
        $sitemap = $this->generateUrl('app_sitemap', [], UrlGeneratorInterface::ABSOLUTE_URL);

        return new Response("User-agent: *\nDisallow: /admin\n\nSitemap: {$sitemap}\n", headers: ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    #[Route('/sitemap.xml', name: 'app_sitemap', methods: ['GET'])]
    public function sitemap(): Response
    {
        $urls = '';
        foreach (['app_landing', 'app_privacy_policy', 'app_terms_of_service'] as $route) {
            $url = htmlspecialchars($this->generateUrl($route, [], UrlGeneratorInterface::ABSOLUTE_URL), ENT_XML1);
            $urls .= "  <url><loc>{$url}</loc></url>\n";
        }

        return new Response(
            "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n{$urls}</urlset>\n",
            headers: ['Content-Type' => 'application/xml; charset=UTF-8'],
        );
    }
}
