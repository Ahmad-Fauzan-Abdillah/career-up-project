<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function robots(): Response
    {
        return response(
            "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /beranda\nDisallow: /profil\nDisallow: /pengaturan\nDisallow: /riwayat\nDisallow: /notifikasi\nSitemap: ".route('sitemap')."\n",
            200,
            ['Content-Type' => 'text/plain; charset=UTF-8'],
        );
    }

    public function sitemap(): Response
    {
        return response()
            ->view('seo.sitemap')
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
