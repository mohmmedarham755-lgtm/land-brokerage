<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $locales = array_keys(config('locales.supported'));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";

        foreach ($locales as $locale) {
            $url = route('home', ['locale' => $locale]);
            $xml .= "    <url>\n";
            $xml .= '        <loc>'.htmlspecialchars($url)."</loc>\n";
            $xml .= "        <changefreq>daily</changefreq>\n";
            $xml .= "        <priority>1.0</priority>\n";
            foreach ($locales as $alternate) {
                $xml .= '        <xhtml:link rel="alternate" hreflang="'.$alternate.'" href="'.htmlspecialchars(route('home', ['locale' => $alternate])).'" />'."\n";
            }
            $xml .= '        <xhtml:link rel="alternate" hreflang="x-default" href="'.htmlspecialchars(route('home', ['locale' => config('app.locale')])).'" />'."\n";
            $xml .= "    </url>\n";
        }

        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
