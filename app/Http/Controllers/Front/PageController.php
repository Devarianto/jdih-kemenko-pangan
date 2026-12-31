<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Cactuar\Admin\Helpers\helper;
use Cactuar\Admin\Helpers\og;

use Cactuar\Admin\Models\Menu;
use Cactuar\Admin\Models\Permalink;
use Cactuar\Admin\Models\Conf;

use App\Models\Gallery;
use App\Models\News;
use App\Models\Document;
use App\Models\RuleType;
use App\Models\RuleTheme;
use App\Models\Infografis;
use App\Models\KamusHukum;
use App\Models\Rating;

use DB;
use Carbon\Carbon;

class PageController extends Controller
{
    public function home()
    {
        $home = Menu::translate()->firstOrFail();

        $rule_types = RuleType::whereIsActive(1)->get();
        $rule_themes = RuleTheme::whereIsActive(1)->orderBy('sort_id')->get();
        $year_peraturan = Document::select('year')
            ->whereIsActive(1)
            ->where('master_document_id', Document::PERATURAN)
            ->orderBy('year', 'desc')
            ->groupBy('year')
            ->get();

        $news_first = News::translate()->whereIsActive(1)->orderBy('date', 'desc')->first();
        $news_others = News::translate()->whereIsActive(1)->offset(1)->limit(3)->orderBy('date', 'desc')->get();

        $gallery_image = Gallery::translate()->whereIsActive(1)->where('type', 'image')->orderBy('date', 'desc')->first();
        $gallery_video = Gallery::translate()->whereIsActive(1)->where('type', 'video')->orderBy('date', 'desc')->first();

        $newest_documents = Document::translate()->whereIsActive(1)->where('master_document_id', Document::PERATURAN)->orderBy('tanggal_penetapan', 'desc')->limit(5)->get();
        $popular_documents = Document::translate()->whereIsActive(1)->orderBy('view_count', 'desc')->limit(4)->get();

        $menus = [];
        //Monografi (termasuk seluruh dokumen pembentukan PUU)
        Document::deactivateOrphanRegulasiDocuments();
        $document_monografi = Document::translate()
            ->whereIsActive(1)
            ->whereIn('master_document_id', Document::monografiGroupMasterIds())
            ->withoutOrphanRegulasi()
            ->orderBy('updated_at', 'desc')->orderBy('created_at', 'desc')->orderBy('id', 'desc');
        $monografi_count = Document::translate()
            ->whereIsActive(1)
            ->whereIn('master_document_id', Document::monografiGroupMasterIds())
            ->withoutOrphanRegulasi()
            ->count();
        $document_monografi = $document_monografi->limit(4)
            ->get();
        $menus['monografi'] = Menu::fe()->whereIsActive(1)->where('type', 'monografi-hukum')->first();

        // Peraturan
        $document_peraturan = Document::translate()
            ->whereIsActive(1)
            ->where('master_document_id', Document::PERATURAN)
            ->orderBy('tanggal_penetapan', 'desc');
        $peraturan_count = $document_peraturan->count();
        $document_peraturan = $document_peraturan->limit(4)
            ->get();
        $menus['peraturan'] = Menu::fe()->whereIsActive(1)->where('type', 'peraturan-hukum')->first();

        // Putusan
        $document_putusan = Document::translate()
            ->whereIsActive(1)
            ->where('master_document_id', Document::PUTUSAN)
            ->orderBy('updated_at', 'desc')->orderBy('created_at', 'desc')->orderBy('id', 'desc');
        $putusan_count = $document_putusan->count();
        $document_putusan = $document_putusan->limit(4)
            ->get();
        $menus['putusan'] = Menu::fe()->whereIsActive(1)->where('type', 'putusan-hukum')->first();

        // Jurnal
        $document_jurnal = Document::translate()
            ->whereIsActive(1)
            ->where('master_document_id', Document::JURNAL)
            ->orderBy('updated_at', 'desc')->orderBy('created_at', 'desc')->orderBy('id', 'desc');
        $jurnal_count = $document_jurnal->count();
        $document_jurnal = $document_jurnal->limit(4)
            ->get();
        $menus['jurnal'] = Menu::fe()->whereIsActive(1)->where('type', 'jurnal-hukum')->first();

        // Kliping
        $document_kliping = Document::translate()
            ->whereIsActive(1)
            ->where('master_document_id', Document::KLIPING)
            ->orderBy('updated_at', 'desc')->orderBy('created_at', 'desc')->orderBy('id', 'desc');
        $kliping_count = $document_kliping->count();
        $document_kliping = $document_kliping->limit(4)
            ->get();
        $menus['kliping'] = Menu::fe()->whereIsActive(1)->where('type', 'kliping-hukum')->first();

        // Majalah
        $document_majalah = Document::translate()
            ->whereIsActive(1)
            ->where('master_document_id', Document::MAJALAH)
            ->orderBy('updated_at', 'desc')->orderBy('created_at', 'desc')->orderBy('id', 'desc');
        $majalah_count = $document_majalah->count();
        $document_majalah = $document_majalah->limit(4)
            ->get();
        $menus['majalah'] = Menu::fe()->whereIsActive(1)->where('type', 'majalah-hukum')->first();

        // Naskah
        $document_naskah = Document::translate()
            ->whereIsActive(1)
            ->where('master_document_id', Document::NASKAH)
            ->orderBy('updated_at', 'desc')->orderBy('created_at', 'desc')->orderBy('id', 'desc');
        $naskah_count = $document_naskah->count();
        $document_naskah = $document_naskah->limit(4)
            ->get();
        $menus['naskah'] = Menu::fe()->whereIsActive(1)->where('type', 'naskah-hukum')->first();


        $now_year = (int) Carbon::now()->format('Y');
        $back_year = (int) Carbon::now()->subYear(4)->format('Y');
        $years = Document::select('year')
            ->whereIsActive(1)
            ->where('master_document_id', Document::PERATURAN)
            ->where('year', '<=', $now_year)
            ->where('year', '>=', $back_year)
            ->groupBy('year')
            ->orderBy("year", 'desc')
            ->get();

        $arr_years = [];
        for ($i=0; $i < 5; $i++) { 
            $arr_years[] = $now_year;
            $now_year -= 1;
        }

        sort($arr_years);

        $get_chart = $this->getChartStatistic($arr_years);
        $home_puu_stats = StatisticController::getStatisticsData();

        $menu_statistic = Menu::fe()->whereIsActive(1)->where('type', 'about-statistik')->first();

        // Rating
        $total_rating = Rating::whereIsActive(1)->count();
        $average = Rating::whereIsActive(1)->avg('rating');
        $avg_rating = round($average, 1);

        $rating = [
            1 => 0,
            2 => 0,
            3 => 0,
            4 => 0,
            5 => 0
        ];

        $get_rating = Rating::select('rating', DB::raw('count(rating) as count_rating'))->whereIsActive(1)->groupBy('rating')->pluck('count_rating', 'rating')->toArray();
        
        foreach ($rating as $key => $data) {
            if (isset($get_rating[$key])) {
                $rating[$key] = $get_rating[$key];
            }
        }
        
        $rating = json_encode($rating);

        $popup = Conf::initial('popup-page');
        
        $artikel_count = $jurnal_count + $majalah_count;
        $document_rancangan = Document::translate()
            ->whereIsActive(1)
            ->where('master_document_id', Document::RANCANGAN_PUU);
        $rancangan_count = $document_rancangan->count();
        $menus['rancangan'] = Menu::fe()->whereIsActive(1)->where('type', 'rancangan-puu')->first();

        return view('dynamic.home', compact(
            'news_first', 'news_others', 'newest_documents', 
            'document_monografi', 'monografi_count', 
            'document_peraturan', 'peraturan_count',
            'document_putusan', 'putusan_count', 
            'document_jurnal', 'jurnal_count', 
            'document_majalah', 'majalah_count', 
            'document_kliping', 'kliping_count', 
            'document_naskah', 'naskah_count', 
            'artikel_count', 'rancangan_count',
            'menus', 'popular_documents', 
            'gallery_image', 'gallery_video', 
            'get_chart', 'home_puu_stats', 'menu_statistic',
            'total_rating', 'avg_rating', 'rating', 'home', 'rule_types', 'rule_themes', 'year_peraturan', 'popup'));
    }

    private function find($id=null)
    {
        if(empty($id)) $id = Permalink::active()->uniqid;

        $menu = Menu::translate()->whereIsActive(1)->findOrFail($id);

        return $menu;
    }

    public function getTemplate()
    {
        $menu = $this->find();
        
        $template = helper::dash2camel('get-'.$menu->type);
        if (!method_exists($this,$template))
            abort(404);
        
        return $this->{$template}($menu);
    }

    public function getAbout($menu)
    {
        return view('dynamic.pages.about', compact('menu'));
    }

    public function getAboutSop($menu)
    {
        return view('dynamic.pages.about-sop', compact('menu'));
    }

    public function getAboutVisiMisi($menu)
    {
        return view('dynamic.pages.about-visimisi', compact('menu'));
    }

    public function getAboutStruktur($menu)
    {
        return view('dynamic.pages.about-struktur', compact('menu'));
    }

    public function getAboutContactUs($menu)
    {
        return view('dynamic.pages.about-contactus', compact('menu'));
    }

    public function getFAQ($menu)
    {
        return view('dynamic.pages.faq', compact('menu'));
    }

    public function getInformasiRancangan($menu)
    {
        return view('dynamic.pages.informasi-rancangan', compact('menu'));
    }

    public function getAboutStatistik($menu)
    {
        $selectedYear = request()->query('year');
        $selectedRuleTypeId = request()->query('rule_type_id');

        $stats = StatisticController::getStatisticsData($selectedYear, $selectedRuleTypeId);
        $matrix = StatisticController::getCrossTabMatrix($selectedYear, $selectedRuleTypeId);
        $overviewStats = StatisticController::getOverviewAndVisitorStats();

        // Populate backward-compatible variables for existing and enhanced blade templates
        $rule_types = collect($stats['by_type'])->map(function($item) {
            return (object) [
                'id' => $item['id'],
                'label' => $item['label'],
                'documents_count' => $item['count'],
                'chart_color' => $item['color'],
                'percentage' => $item['percentage'],
            ];
        });

        $years = collect($stats['filters']['available_years'])->map(function($y) {
            return (object) ['year' => $y];
        });

        $colors = collect($stats['by_type'])->pluck('color')->toArray();
        $arr_rule_label = collect($stats['by_type'])->pluck('label')->toArray();
        $arr_rule_count = collect($stats['by_type'])->pluck('count')->toArray();

        $get_chart = [
            'berlaku' => [
                'year' => collect($stats['by_year'])->pluck('year')->toArray(),
                'data' => collect($stats['by_year'])->pluck('berlaku_count')->toArray(),
            ],
            'tidak-berlaku' => [
                'year' => collect($stats['by_year'])->pluck('year')->toArray(),
                'data' => collect($stats['by_year'])->pluck('tidak_berlaku_count')->toArray(),
            ],
        ];

        return view('dynamic.pages.about-statistik', compact(
            'menu', 'rule_types', 'years', 'colors', 'arr_rule_label', 'arr_rule_count', 'get_chart', 'stats', 'matrix', 'overviewStats'
        ));
    }

    public function getChartStatistic($years)
    {
        $now_year = (int) Carbon::now()->format('Y');
        $back_year = (int) Carbon::now()->subYear(4)->format('Y');
        
        $year_berlaku = Document::select('year', DB::raw('count(year) as count_year'))
            ->whereIsActive(1)
            ->where('master_document_id', Document::PERATURAN)
            ->where('status_berlaku', 1)
            ->where('year', '<=', $now_year)
            ->where('year', '>=', $back_year)
            ->groupBy('year')
            ->pluck('count_year', 'year')
            ->toArray();

        $year_tidak_berlaku = Document::select('year', DB::raw('count(year) as count_year'))
            ->whereIsActive(1)
            ->where('master_document_id', Document::PERATURAN)
            ->where('status_berlaku', 0)
            ->where('year', '<=', $now_year)
            ->where('year', '>=', $back_year)
            ->groupBy('year')
            ->pluck('count_year', 'year')
            ->toArray();

        $arr_year_berlaku = [
            'year' => [],
            'data' => [],
        ];
        $arr_year_tidak_berlaku = [
            'year' => [],
            'data' => [],
        ];

        foreach ($years as $data) {
            $arr_year_berlaku['year'][] = $data;
            $arr_year_berlaku['data'][] = isset($year_berlaku[$data]) ? $year_berlaku[$data] : 0;
        }

        foreach ($years as $data) {
            $arr_year_tidak_berlaku['year'][] = $data;
            $arr_year_tidak_berlaku['data'][] = isset($year_tidak_berlaku[$data]) ? $year_tidak_berlaku[$data] : 0;
        }

        return ['berlaku' => $arr_year_berlaku, 'tidak-berlaku' => $arr_year_tidak_berlaku];
    }

    private function syncInstagramReels2026(): void
    {
        try {
            $reels = [
                [
                    'code' => 'DfERKn4RQiF',
                    'embed_url' => 'https://www.instagram.com/reel/DfERKn4RQiF/embed/',
                    'date' => '2026-10-27',
                    'thumb' => 'images/gallery/reel-fgd-policy-brief-ketahanan-pangan-2026-10-27.jpg',
                    'slug' => 'fgd-penyusunan-policy-brief-nasional-isu-ketahanan-pangan',
                    'title_id' => 'FGD Penyusunan Policy Brief Nasional Isu Ketahanan Pangan',
                    'title_en' => 'FGD on Drafting National Policy Brief on Food Security Issues',
                    'gallery_desc_id' => 'Biro Hukum dan Kerja Sama Kemenko Bidang Pangan menghadiri Focus Group Discussion (FGD) Penyusunan Policy Brief Nasional Isu Ketahanan Pangan pada 27 Oktober 2026.',
                    'gallery_desc_en' => 'The Legal and Cooperation Bureau of the Coordinating Ministry for Food Affairs attended the FGD on Drafting National Policy Brief on Food Security Issues on October 27, 2026.',
                    'news_desc_id' => '<p><strong>JAKARTA</strong> – Biro Hukum dan Kerja Sama Kementerian Koordinator Bidang Pangan menghadiri kegiatan <em>Focus Group Discussion</em> (FGD) Penyusunan <em>Policy Brief</em> Nasional Isu Ketahanan Pangan pada tanggal 27 Oktober 2026.</p><p>Forum ini membahas penguatan tata kelola, sinkronisasi regulasi, integrasi data, serta rantai nilai pangan nasional bersama para pemangku kepentingan lintas kementerian/lembaga guna mendukung ketahanan pangan yang berkelanjutan.</p><p>Melalui kolaborasi lintas lembaga ini, diharapkan rumusan kebijakan dan regulasi di bidang pangan semakin responsif, terpadu, dan memberikan kepastian hukum bagi seluruh pelaku sektor pangan.</p>',
                    'news_desc_en' => '<p><strong>JAKARTA</strong> – The Legal and Cooperation Bureau of the Coordinating Ministry for Food Affairs participated in the Focus Group Discussion (FGD) on Drafting the National Policy Brief on Food Security Issues on October 27, 2026.</p><p>The forum discussed strengthening governance, regulatory synchronization, data integration, and the national food value chain with cross-ministerial and institutional stakeholders to support sustainable food security.</p>',
                ],
                [
                    'code' => 'DfHyKhOBVJp',
                    'embed_url' => 'https://www.instagram.com/reel/DfHyKhOBVJp/embed/',
                    'date' => '2026-10-28',
                    'thumb' => 'images/gallery/reel-bimtek-penyusunan-abstrak-puu-2026-10-28.jpg',
                    'slug' => 'bimbingan-teknis-penyusunan-abstrak-peraturan-perundang-undangan-jdih-kemenko-pangan',
                    'title_id' => 'Bimbingan Teknis Penyusunan Abstrak Peraturan Perundang-undangan (PUU) JDIH Kemenko Pangan',
                    'title_en' => 'Technical Guidance on Drafting Legal Regulation Abstracts for JDIH Kemenko Pangan',
                    'gallery_desc_id' => 'Biro Hukum dan Kerja Sama Kemenko Bidang Pangan menyelenggarakan Bimbingan Teknis Penyusunan Abstrak PUU bersama narasumber BPHN Kementerian Hukum pada Rabu, 28 Oktober 2026.',
                    'gallery_desc_en' => 'The Legal and Cooperation Bureau organized Technical Guidance on Drafting Legal Regulation Abstracts with BPHN Ministry of Law on October 28, 2026.',
                    'news_desc_id' => '<p><strong>JAKARTA</strong> – Biro Hukum dan Kerja Sama Kementerian Koordinator Bidang Pangan menyelenggarakan kegiatan Bimbingan Teknis Penyusunan Abstrak Peraturan Perundang-undangan (PUU) bagi tim pengelola JDIH di lingkungan Kementerian Koordinator Bidang Pangan pada Rabu, 28 Oktober 2026.</p><p>Kegiatan ini menghadirkan narasumber dari Badan Pembinaan Hukum Nasional (BPHN), Kementerian Hukum, yang memaparkan teknik serta standar penyusunan abstrak peraturan perundang-undangan sesuai Standar Pengelolaan JDIHN.</p><p>Melalui bimbingan teknis ini, kualitas pengolahan dokumen hukum pada portal JDIH Kemenko Pangan diharapkan semakin meningkat sehingga informasi hukum dapat lebih mudah dicari, dibaca, dan dipahami oleh masyarakat.</p>',
                    'news_desc_en' => '<p><strong>JAKARTA</strong> – The Legal and Cooperation Bureau of the Coordinating Ministry for Food Affairs held Technical Guidance on Drafting Legal Regulation Abstracts for the JDIH management team on Wednesday, October 28, 2026.</p><p>Featuring resource persons from the National Law Development Agency (BPHN), Ministry of Law, the session covered techniques and standards for drafting legal abstracts in accordance with JDIHN Management Standards to enhance public access to legal information.</p>',
                ],
                [
                    'code' => 'DfqmJenPiyY',
                    'embed_url' => 'https://www.instagram.com/reel/DfqmJenPiyY/embed/',
                    'date' => '2026-11-06',
                    'thumb' => 'images/gallery/reel-konsultasi-publik-peta-jalan-perdagangan-karbon-2026-11-06.jpg',
                    'slug' => 'konsultasi-publik-rancangan-permenko-peta-jalan-perdagangan-karbon-nasional-pjpkn',
                    'title_id' => 'Konsultasi Publik Rancangan Permenko Bidang Pangan tentang Tata Cara Penyusunan dan Penetapan Peta Jalan Perdagangan Karbon Nasional (PJPKN)',
                    'title_en' => 'Public Consultation on Draft Coordinating Minister Regulation on National Carbon Trading Roadmap (PJPKN)',
                    'gallery_desc_id' => 'Kementerian Koordinator Bidang Pangan menggelar Konsultasi Publik Rancangan Permenko tentang Peta Jalan Perdagangan Karbon Nasional (PJPKN) di Jakarta pada Jumat, 6 November 2026.',
                    'gallery_desc_en' => 'The Coordinating Ministry for Food Affairs held a Public Consultation on the Draft Regulation on the National Carbon Trading Roadmap (PJPKN) in Jakarta on November 6, 2026.',
                    'news_desc_id' => '<p><strong>JAKARTA</strong> – Kementerian Koordinator Bidang Pangan menggelar Konsultasi Publik Rancangan Peraturan Menteri Koordinator Bidang Pangan tentang Tata Cara Penyusunan dan Penetapan Peta Jalan Perdagangan Karbon Nasional (PJPKN) di Jakarta pada Jumat, 6 November 2026.</p><p>Kegiatan ini merupakan tindak lanjut amanat Pasal 58 ayat (7) Peraturan Presiden Nomor 110 Tahun 2025, sekaligus forum lintas kementerian/lembaga dan mitra pembangunan untuk menjaring masukan publik serta memperkuat substansi regulasi sesuai prinsip <em>meaningful participation</em>.</p><p>Melalui tata kelola yang jelas dan kolaboratif, Pemerintah terus mendorong terwujudnya ekosistem perdagangan karbon nasional yang berintegritas dan berkualitas tinggi guna mendukung target pengendalian emisi gas rumah kaca nasional.</p>',
                    'news_desc_en' => '<p><strong>JAKARTA</strong> – The Coordinating Ministry for Food Affairs held a Public Consultation on the Draft Regulation of the Coordinating Minister for Food Affairs concerning Procedures for Drafting and Establishing the National Carbon Trading Roadmap (PJPKN) in Jakarta on Friday, November 6, 2026.</p><p>Implementing Article 58 paragraph (7) of Presidential Regulation Number 110 of 2025, the cross-ministerial forum gathered stakeholder input based on meaningful participation principles to build a high-integrity national carbon trading ecosystem.</p>',
                ],
                [
                    'code' => 'aeLYg7KHCfw',
                    'embed_type' => 'youtube',
                    'embed_url' => 'https://www.youtube.com/embed/aeLYg7KHCfw',
                    'date' => '2026-12-08',
                    'thumb' => 'images/gallery/yt-policy-expose-fkk-2026-12-08.jpg',
                    'slug' => 'policy-expose-forum-komunikasi-kebijakan-fkk-tahun-2026',
                    'title_id' => 'Policy Expose Forum Komunikasi Kebijakan (FKK) Tahun 2026',
                    'title_en' => 'Policy Expose of the 2026 Policy Communication Forum (FKK)',
                    'gallery_desc_id' => 'Kementerian Koordinator Bidang Pangan berpartisipasi dalam kegiatan Policy Expose Forum Komunikasi Kebijakan (FKK) Tahun 2026 yang diselenggarakan oleh Badan Strategi Kebijakan Hukum, Kementerian Hukum, di Graha Pengayoman, Jakarta, Selasa (8/12/2026).',
                    'gallery_desc_en' => 'The Coordinating Ministry for Food Affairs participated in the 2026 Policy Communication Forum (FKK) Policy Expose organized by the Legal Policy Strategy Agency, Ministry of Law, at Graha Pengayoman, Jakarta, on December 8, 2026.',
                    'news_desc_id' => '<p><strong>JAKARTA</strong> – Kementerian Koordinator Bidang Pangan turut berpartisipasi dalam kegiatan <em>Policy Expose</em> Forum Komunikasi Kebijakan (FKK) Tahun 2026 yang diselenggarakan oleh Badan Strategi Kebijakan Hukum, Kementerian Hukum, pada Selasa, 8 Desember 2026 di Graha Pengayoman, Jakarta.</p><p>Kegiatan ini menjadi wadah kolaborasi lintas kementerian/lembaga dalam menyampaikan hasil kajian dan rekomendasi kebijakan berbasis bukti (<em>evidence-based policy</em>) terhadap tiga isu strategis nasional, yaitu ketahanan pangan, ketahanan energi, dan transformasi digital pemerintahan.</p><p>Melalui forum ini, diharapkan terbangun sinergi dan keterpaduan kebijakan antarinstansi guna mendukung perumusan kebijakan yang lebih efektif, terarah, dan berdampak bagi masyarakat dalam mewujudkan tata kelola pemerintahan yang semakin baik serta mendukung pencapaian Asta Cita.</p>',
                    'news_desc_en' => '<p><strong>JAKARTA</strong> – The Coordinating Ministry for Food Affairs participated in the 2026 Policy Communication Forum (FKK) Policy Expose organized by the Legal Policy Strategy Agency, Ministry of Law, on Tuesday, December 8, 2026, at Graha Pengayoman, Jakarta.</p><p>This event served as a cross-ministerial collaboration platform to present research findings and evidence-based policy recommendations on three national strategic issues: food security, energy security, and government digital transformation.</p><p>Through this forum, stronger inter-agency policy synergy and alignment are expected to support more effective, targeted, and impactful policymaking for the public.</p>',
                ],
            ];

            $galeriClassId = \DB::table('video_classifications')->where('code', 'galeri')->value('id') ?: 1;

            foreach ($reels as $reel) {
                $srcThumb = public_path($reel['thumb']);
                $dstThumb = public_path('assets/source/' . $reel['thumb']);
                if (file_exists($srcThumb) && !file_exists($dstThumb)) {
                    @mkdir(dirname($dstThumb), 0755, true);
                    @copy($srcThumb, $dstThumb);
                }

                $thumbJson = json_encode([
                    'path' => $reel['thumb'],
                    'alt_id' => $reel['title_id'],
                    'alt_en' => $reel['title_en'],
                ]);

                // 1. Sync ke Galeri (Video)
                $existingGallery = Gallery::where('type', 'video')
                    ->where('iframe', $reel['embed_url'])
                    ->first();
                if (!$existingGallery) {
                    $g = new Gallery;
                    $g->thumbnail = $thumbJson;
                    $g->type = 'video';
                    $g->iframe = $reel['embed_url'];
                    $g->date = $reel['date'];
                    $g->sort_id = 0;
                    $g->is_active = 1;
                    $g->save();

                    \DB::table('galleries_lang')->insertOrIgnore([
                        [
                            'base_id' => $g->id,
                            'lang' => 'id',
                            'title' => $reel['title_id'],
                            'description' => $reel['gallery_desc_id'],
                        ],
                        [
                            'base_id' => $g->id,
                            'lang' => 'en',
                            'title' => $reel['title_en'],
                            'description' => $reel['gallery_desc_en'],
                        ],
                    ]);

                    \DB::table('gallery_video_classifications')->insertOrIgnore([
                        'gallery_id' => $g->id,
                        'classification_id' => $galeriClassId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // 2. Sync ke Berita (News) beserta embed video Reels di dalam konten berita
                $hasNewsPerm = \DB::table('permalinks')
                    ->where('module', 'information-news')
                    ->where('permalink', $reel['slug'])
                    ->exists();
                if (!$hasNewsPerm) {
                    $n = new News;
                    $n->thumbnail = $thumbJson;
                    $n->thumbnail_home_small = $thumbJson;
                    $n->thumbnail_home_large = $thumbJson;
                    $n->image = $thumbJson;
                    $n->date = $reel['date'];
                    $n->is_active = 1;
                    $n->save();

                    $embedHtml = ($reel['embed_type'] ?? 'instagram') === 'youtube'
                        ? '<div style="margin:24px auto;max-width:420px;text-align:center;"><iframe width="100%" height="640" src="' . $reel['embed_url'] . '" title="' . e($reel['title_id']) . '" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen style="border-radius:12px;border:1px solid #e2e8f0;background:#000;"></iframe></div>'
                        : '<div style="margin:24px auto;max-width:420px;text-align:center;"><iframe src="' . $reel['embed_url'] . '" width="100%" height="640" frameborder="0" scrolling="no" allowtransparency="true" allowfullscreen style="border-radius:12px;border:1px solid #e2e8f0;background:#fff;"></iframe></div>';

                    \DB::table('news_lang')->insertOrIgnore([
                        [
                            'base_id' => $n->id,
                            'lang' => 'id',
                            'title' => $reel['title_id'],
                            'description' => $reel['news_desc_id'] . $embedHtml,
                        ],
                        [
                            'base_id' => $n->id,
                            'lang' => 'en',
                            'title' => $reel['title_en'],
                            'description' => $reel['news_desc_en'] . $embedHtml,
                        ],
                    ]);

                    foreach ([
                        'id' => [$reel['slug'], $reel['title_id'], $reel['news_desc_id']],
                        'en' => [$reel['slug'] . '-en', $reel['title_en'], $reel['news_desc_en']],
                    ] as $langCode => $pInfo) {
                        \DB::table('permalinks')->updateOrInsert(
                            ['module' => 'information-news', 'uniqid' => (string) $n->id, 'lang' => $langCode],
                            [
                                'permalink' => $pInfo[0],
                                'label' => \Illuminate\Support\Str::limit($pInfo[1], 250, ''),
                                'description' => \Illuminate\Support\Str::limit(strip_tags($pInfo[2]), 250, ''),
                                'searchable' => $pInfo[1] . ' ' . strip_tags($pInfo[2]),
                                'is_active' => 1,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );
                    }
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('syncInstagramReels2026 failed: ' . $e->getMessage());
        }
    }

    public function getInformasiGaleri($menu)
    {
        $this->syncInstagramReels2026();
        $galleries = Gallery::translate()->whereIsActive(1);

        $filter = request()->query('filter', 'all');
        if ($filter == 'image') {
            $galleries = $galleries->where('type', 'image');
        } else if ($filter == 'video') {
            $galleries = $galleries->where('type', 'video')
                ->whereHas('classifications', function($q) {
                    $q->where('code', 'galeri');
                });
        } else {
            // 'all': images OR videos that have the 'galeri' classification
            $galleries = $galleries->where(function($q) {
                $q->where('type', 'image')
                  ->orWhere(function($sub) {
                      $sub->where('type', 'video')
                          ->whereHas('classifications', function($c) {
                              $c->where('code', 'galeri');
                          });
                  });
            });
        }
        
        if (request()->query('sort') == 'oldest') {
            $galleries = $galleries->orderBy('date', 'asc')->orderBy('id', 'asc');
        } else {
            $galleries = $galleries->orderBy('date', 'desc')->orderBy('sort_id', 'asc')->orderBy('id', 'desc');
        }
        
        $galleries = $galleries->paginate(9);
        
        return view('dynamic.pages.informasi-galeri', compact('menu', 'galleries'));
    }

    public function getInformasiInfografis($menu)
    {
        try {
            $hasTataNaskah = \Cactuar\Admin\Models\Permalink::where('module', 'information-infografis')
                ->where('permalink', 'tata-naskah-dinas-kementerian-koordinator-bidang-pangan')
                ->exists();
            if (!$hasTataNaskah) {
                $existingRow = \DB::table('infografis')->where('date', '2026-08-26')->where('thumbnail', 'like', '%tata-naskah-dinas%')->first();
                if ($existingRow) {
                    $itemId = $existingRow->id;
                } else {
                    $item = new Infografis;
                    $item->thumbnail = json_encode([
                        'path' => 'images/infografis/tata-naskah-dinas-cover.jpg.webp',
                        'alt_id' => 'Tata Naskah Dinas Kementerian Koordinator Bidang Pangan',
                        'alt_en' => 'Official Document Management of the Coordinating Ministry for Food Affairs',
                    ]);
                    $item->date = '2026-08-26';
                    $item->view_count = 0;
                    $item->is_active = 1;
                    $item->save();
                    $itemId = $item->id;
                }

                $descId = '<p>Kementerian Koordinator Bidang Pangan telah menetapkan Peraturan Menteri Koordinator Bidang Pangan Nomor 5 Tahun 2026 tentang Tata Naskah Dinas Kementerian Koordinator Bidang Pangan.</p><p>Peraturan ini menjadi pedoman dalam penyelenggaraan Tata Naskah Dinas, mulai dari jenis, susunan, dan bentuk Naskah Dinas, pembuatan, pengamanan, pejabat penandatangan, hingga pengendalian Naskah Dinas untuk mendukung tertib administrasi dan komunikasi kedinasan di lingkungan Kementerian Koordinator Bidang Pangan.</p>';
                $descEn = '<p>The Coordinating Ministry for Food Affairs has enacted Regulation of the Coordinating Minister for Food Affairs Number 5 of 2026 concerning Official Document Management of the Coordinating Ministry for Food Affairs.</p><p>This regulation serves as a guideline for organizing Official Document Management, covering types, structure, and format of Official Documents, drafting, security, signing officials, and control of Official Documents to support administrative order and official communication within the Coordinating Ministry for Food Affairs.</p>';

                \DB::table('infografis_lang')->where('base_id', $itemId)->delete();
                \DB::table('infografis_lang')->insert([
                    [
                        'base_id' => $itemId,
                        'lang' => 'id',
                        'title' => 'Tata Naskah Dinas Kementerian Koordinator Bidang Pangan',
                        'description' => $descId,
                    ],
                    [
                        'base_id' => $itemId,
                        'lang' => 'en',
                        'title' => 'Official Document Management of the Coordinating Ministry for Food Affairs',
                        'description' => $descEn,
                    ],
                ]);

                foreach ([
                    'id' => ['tata-naskah-dinas-kementerian-koordinator-bidang-pangan', 'Tata Naskah Dinas Kementerian Koordinator Bidang Pangan'],
                    'en' => ['tata-naskah-dinas-kementerian-koordinator-bidang-pangan-en', 'Official Document Management of the Coordinating Ministry for Food Affairs'],
                ] as $langCode => $pData) {
                    $p = new \Cactuar\Admin\Models\Permalink;
                    $p->uniqid = $itemId;
                    $p->module = 'information-infografis';
                    $p->lang = $langCode;
                    $p->permalink = $pData[0];
                    $p->label = $pData[1];
                    $p->description = '';
                    $p->searchable = $pData[1];
                    $p->save();
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('Sync Tata Naskah Dinas Infografis failed: ' . $e->getMessage());
        }

        // Sync Infografis Permenko Nomor 1 Tahun 2026 (mulai dari Slide 2..5 IG DTSfCL3kYkF)
        try {
            $slidesPermenko1 = [
                'images/infografis/permenko-1-2026-otk-slide-2.jpg',
                'images/infografis/permenko-1-2026-otk-slide-3.jpg',
                'images/infografis/permenko-1-2026-otk-slide-4.jpg',
                'images/infografis/permenko-1-2026-otk-slide-5.jpg',
            ];
            foreach ($slidesPermenko1 as $relImg) {
                $srcImg = public_path($relImg);
                $dstImg = public_path('assets/source/' . $relImg);
                if (file_exists($srcImg) && !file_exists($dstImg)) {
                    @mkdir(dirname($dstImg), 0755, true);
                    @copy($srcImg, $dstImg);
                }
            }

            $slugP1 = 'perubahan-atas-permenko-bidang-pangan-nomor-1-tahun-2024-tentang-organisasi-dan-tata-kerja';
            $hasP1 = \Cactuar\Admin\Models\Permalink::where('module', 'information-infografis')
                ->where('permalink', $slugP1)
                ->exists();
            if (!$hasP1) {
                $titleId = 'Perubahan atas Permenko Bidang Pangan Nomor 1 Tahun 2024 tentang Organisasi dan Tata Kerja';
                $titleEn = 'Amendment to Coordinating Minister Regulation No. 1 of 2024 on Organization and Work Procedures';
                $descId = '<p>Telah terbit Peraturan Menteri Koordinator Bidang Pangan Nomor 1 Tahun 2026 tentang Perubahan atas Peraturan Menteri Koordinator Bidang Pangan Nomor 1 Tahun 2024 tentang Organisasi dan Tata Kerja Kementerian Koordinator Bidang Pangan.</p><p>Perubahan ini merupakan langkah strategis untuk memperkuat struktur organisasi dan meningkatkan efisiensi kerja demi mewujudkan ketahanan pangan nasional yang lebih kokoh.</p>';
                $descEn = '<p>The Coordinating Ministry for Food Affairs has enacted Regulation of the Coordinating Minister for Food Affairs Number 1 of 2026 concerning the Amendment to Regulation Number 1 of 2024 on Organization and Work Procedures of the Coordinating Ministry for Food Affairs.</p>';

                $item = new Infografis;
                $item->thumbnail = json_encode([
                    'path' => $slidesPermenko1[0],
                    'alt_id' => $titleId,
                    'alt_en' => $titleEn,
                ]);
                $item->date = '2026-01-09';
                $item->view_count = 0;
                $item->is_active = 1;
                $item->save();
                $itemId = $item->id;

                \DB::table('infografis_lang')->insertOrIgnore([
                    ['base_id' => $itemId, 'lang' => 'id', 'title' => $titleId, 'description' => $descId],
                    ['base_id' => $itemId, 'lang' => 'en', 'title' => $titleEn, 'description' => $descEn],
                ]);

                foreach ([
                    'id' => [$slugP1, $titleId],
                    'en' => [$slugP1 . '-en', $titleEn],
                ] as $langCode => $pData) {
                    \DB::table('permalinks')->updateOrInsert(
                        ['module' => 'information-infografis', 'uniqid' => (string) $itemId, 'lang' => $langCode],
                        [
                            'permalink' => $pData[0],
                            'label' => $pData[1],
                            'description' => '',
                            'searchable' => $pData[1],
                            'is_active' => 1,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                }

                foreach ($slidesPermenko1 as $sIdx => $slidePath) {
                    $wId = \DB::table('widgets')->insertGetId([
                        'uniqid' => (string) $itemId,
                        'module' => 'information-infografis',
                        'key' => 'image',
                        'parent_id' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    \DB::table('widget_detail')->insert([
                        'widget_id' => $wId,
                        'lang' => '',
                        'field_name' => 'image',
                        'val' => json_encode([
                            'path' => $slidePath,
                            'alt_id' => $titleId . ' - Slide ' . ($sIdx + 2),
                            'alt_en' => $titleEn . ' - Slide ' . ($sIdx + 2),
                        ]),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('Sync Permenko 1/2026 Infografis failed: ' . $e->getMessage());
        }

        // Sync 3 Infografis terbaru: Permenko 6/2026 (NEK), Permenko 7/2026 (Tunkin), Permenko 8/2026 (OTK Perubahan Kedua)
        try {
            $batchInfografis2026 = [
                [
                    'slug' => 'permenko-nomor-6-tahun-2026-tentang-struktur-dan-tata-kerja-komite-pengarah-sekretariat-dan-pokja-nek-grk',
                    'date' => '2026-12-21',
                    'title_id' => 'Permenko Bidang Pangan Nomor 6 Tahun 2026 tentang Struktur dan Tata Kerja Komite Pengarah, Sekretariat, dan Kelompok Kerja Penyelenggaraan Instrumen NEK dan Pengendalian Emisi GRK Nasional',
                    'title_en' => 'Coordinating Minister Regulation No. 6 of 2026 on Steering Committee, Secretariat, and Working Groups for Carbon Economic Value Instruments and GHG Emission Control',
                    'desc_id' => '<p>Peraturan Menteri Koordinator Bidang Pangan Nomor 6 Tahun 2026 mengatur struktur dan tata kerja Komite Pengarah, Sekretariat, serta Kelompok Kerja dalam penyelenggaraan instrumen Nilai Ekonomi Karbon (NEK) dan pengendalian emisi Gas Rumah Kaca (GRK) nasional guna mencapai target NDC.</p>',
                    'desc_en' => '<p>Coordinating Minister for Food Affairs Regulation Number 6 of 2026 governs the structure and work procedures of the Steering Committee, Secretariat, and Working Groups for Carbon Economic Value (NEK) instruments and national GHG emission control.</p>',
                    'slides' => array_map(fn ($i) => "images/infografis/permenko-6-2026-nek-slide-{$i}.jpg", range(1, 5)),
                ],
                [
                    'slug' => 'permenko-nomor-7-tahun-2026-tentang-perubahan-atas-permenko-nomor-4-tahun-2025-tentang-tunjangan-kinerja',
                    'date' => '2026-12-21',
                    'title_id' => 'Permenko Bidang Pangan Nomor 7 Tahun 2026 tentang Perubahan atas Permenko Nomor 4 Tahun 2025 tentang Pelaksanaan Pemberian Tunjangan Kinerja bagi Pegawai di Lingkungan Kemenko Bidang Pangan',
                    'title_en' => 'Coordinating Minister Regulation No. 7 of 2026 Amending Regulation No. 4 of 2025 on Performance Allowances for Employees at the Coordinating Ministry for Food Affairs',
                    'desc_id' => '<p>Peraturan Menteri Koordinator Bidang Pangan Nomor 7 Tahun 2026 menyisipkan ketentuan pemberian Tunjangan Kinerja bagi Wakil Menteri Koordinator sebesar 90% dari tunjangan kinerja Menteri Koordinator serta penegasan pembayaran terhitung sejak tanggal pelantikan.</p>',
                    'desc_en' => '<p>Coordinating Minister for Food Affairs Regulation Number 7 of 2026 sets performance allowance provisions for the Deputy Coordinating Minister at 90% of the Coordinating Minister allowance, effective from the date of inauguration.</p>',
                    'slides' => array_map(fn ($i) => "images/infografis/permenko-7-2026-tunkin-slide-{$i}.jpg", range(1, 3)),
                ],
                [
                    'slug' => 'permenko-nomor-8-tahun-2026-tentang-perubahan-kedua-atas-permenko-nomor-1-tahun-2024-tentang-otk',
                    'date' => '2026-12-21',
                    'title_id' => 'Permenko Bidang Pangan Nomor 8 Tahun 2026 tentang Perubahan Kedua atas Permenko Nomor 1 Tahun 2024 tentang Organisasi dan Tata Kerja Kementerian Koordinator Bidang Pangan',
                    'title_en' => 'Coordinating Minister Regulation No. 8 of 2026 on Second Amendment to Regulation No. 1 of 2024 on Organization and Work Procedures of the Coordinating Ministry for Food Affairs',
                    'desc_id' => '<p>Peraturan Menteri Koordinator Bidang Pangan Nomor 8 Tahun 2026 mengatur perubahan kedua atas Organisasi dan Tata Kerja Kementerian Koordinator Bidang Pangan untuk memperkuat koordinasi dan efektivitas pelaksanaan tugas di bidang pangan nasional.</p>',
                    'desc_en' => '<p>Coordinating Minister for Food Affairs Regulation Number 8 of 2026 stipulates the second amendment to the Organization and Work Procedures of the Coordinating Ministry for Food Affairs.</p>',
                    'slides' => array_map(fn ($i) => "images/infografis/permenko-8-2026-otk2-slide-{$i}.jpg", range(1, 11)),
                ],
            ];

            foreach ($batchInfografis2026 as $inf) {
                foreach ($inf['slides'] as $relImg) {
                    $srcImg = public_path($relImg);
                    $dstImg = public_path('assets/source/' . $relImg);
                    if (file_exists($srcImg) && !file_exists($dstImg)) {
                        @mkdir(dirname($dstImg), 0755, true);
                        @copy($srcImg, $dstImg);
                    }
                }

                $exists = \Cactuar\Admin\Models\Permalink::where('module', 'information-infografis')
                    ->where('permalink', $inf['slug'])
                    ->exists();
                if ($exists) {
                    continue;
                }

                $item = new Infografis;
                $item->thumbnail = json_encode([
                    'path' => $inf['slides'][0],
                    'alt_id' => $inf['title_id'],
                    'alt_en' => $inf['title_en'],
                ]);
                $item->date = $inf['date'];
                $item->view_count = 0;
                $item->is_active = 1;
                $item->save();
                $itemId = $item->id;

                \DB::table('infografis_lang')->insertOrIgnore([
                    ['base_id' => $itemId, 'lang' => 'id', 'title' => $inf['title_id'], 'description' => $inf['desc_id']],
                    ['base_id' => $itemId, 'lang' => 'en', 'title' => $inf['title_en'], 'description' => $inf['desc_en']],
                ]);

                foreach ([
                    'id' => [$inf['slug'], $inf['title_id']],
                    'en' => [$inf['slug'] . '-en', $inf['title_en']],
                ] as $langCode => $pData) {
                    \DB::table('permalinks')->updateOrInsert(
                        ['module' => 'information-infografis', 'uniqid' => (string) $itemId, 'lang' => $langCode],
                        [
                            'permalink' => $pData[0],
                            'label' => $pData[1],
                            'description' => '',
                            'searchable' => $pData[1],
                            'is_active' => 1,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                }

                foreach ($inf['slides'] as $sIdx => $slidePath) {
                    $wId = \DB::table('widgets')->insertGetId([
                        'uniqid' => (string) $itemId,
                        'module' => 'information-infografis',
                        'key' => 'image',
                        'parent_id' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    \DB::table('widget_detail')->insert([
                        'widget_id' => $wId,
                        'lang' => '',
                        'field_name' => 'image',
                        'val' => json_encode([
                            'path' => $slidePath,
                            'alt_id' => $inf['title_id'] . ' - Slide ' . ($sIdx + 1),
                            'alt_en' => $inf['title_en'] . ' - Slide ' . ($sIdx + 1),
                        ]),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('Sync batchInfografis2026 failed: ' . $e->getMessage());
        }

        $infografis = Infografis::translate()->whereIsActive(1);

        if (request()->query('sort') == 'latest') {
            $infografis = $infografis->orderBy('date', 'desc')->orderBy('infografis.id', 'desc');
        } else if (request()->query('sort') == 'oldest') {
            $infografis = $infografis->orderBy('date', 'asc')->orderBy('infografis.id', 'asc');
        } else {
            $infografis = $infografis->orderBy('date', 'desc')->orderBy('infografis.id', 'desc');
        }
        
        $infografis = $infografis->paginate(12);
        
        return view('dynamic.pages.documentlainnya-infografis', compact('menu', 'infografis'));
    }

    public function getInformasiInfografisDetail()
    {
        $id = Permalink::active()->uniqid;
        $infografis = Infografis::translate()->whereIsActive(1)->findOrFail($id);
        $infografis->view_count += 1;
        $infografis->save();
        
        $menu = Menu::fe()->whereIsActive(1)->where('type', 'informasi-infografis')->first();
        $others = Infografis::translate()->whereIsActive(1)->where('id', '!=', $infografis->id)
            ->inRandomOrder()
            ->limit(4)
            ->get()
            ->sortByDesc('date')
            ->values();

        return view('dynamic.pages.documentlainnya-infografis-detail', compact('infografis', 'menu', 'others'));
    }

    public function getNews($menu)
    {
        $this->syncInstagramReels2026();
        $news = News::translate()->whereIsActive(1);


        if (request()->query('sort') == 'latest') {
            $news = $news->orderBy('date', 'desc');
        } else if (request()->query('sort') == 'oldest') {
            $news = $news->orderBy('date', 'asc');
        } else {
            $news = $news->orderBy('date', 'desc');
        }
        
        $news = $news->paginate(9);
        
        return view('dynamic.pages.documentlainnya-berita', compact('menu', 'news'));
    }

    public function getNewsDetail()
    {
        $id = Permalink::active()->uniqid;
        $news = News::translate()->whereIsActive(1)->findOrFail($id);
        $menu = Menu::fe()->whereIsActive(1)->where('type', 'news')->first();
        $others = News::translate()->whereIsActive(1)->where('id', '!=', $news->id)
            ->inRandomOrder()
            ->limit(3)
            ->get()
            ->sortByDesc('date')
            ->values();

        $relatedVideo = null;
        if (stripos((string) $news->description, '<iframe') === false && !empty($news->date)) {
            $newsTitleNorm = mb_strtolower(trim((string) $news->translated('title')));
            $candidates = Gallery::translate()->whereIsActive(1)->where('type', 'video')->where('date', $news->date)->get();
            foreach ($candidates as $cand) {
                $candTitleNorm = mb_strtolower(trim((string) $cand->translated('title')));
                similar_text($newsTitleNorm, $candTitleNorm, $pct);
                if ($pct >= 55 || ($newsTitleNorm !== '' && $candTitleNorm !== '' && (str_contains($newsTitleNorm, $candTitleNorm) || str_contains($candTitleNorm, $newsTitleNorm)))) {
                    $relatedVideo = $cand;
                    break;
                }
            }
        }
            
        return view('dynamic.pages.documentlainnya-berita-detail', compact('news', 'menu', 'others', 'relatedVideo'));
    }

    public function getInformasiKamusHukum($menu)
    {
        $kamus = KamusHukum::translate()->whereIsActive(1);

        if (request()->query('option') && request()->query('option') != 'all') {
            $kamus = $kamus->where('title', 'like', request()->query('option').'%');
        }

        if (request()->query('search')) {
            $kamus = $kamus->where('title', 'like', '%'.request()->query('search').'%');
        }
        
        $kamus = $kamus->orderBy('title', 'asc')->paginate(6);
        
        return view('dynamic.pages.documentlainnya-kamus-hukum', compact('menu', 'kamus'));
    }

    public function getInformasiKamusHukumDetail()
    {
        $id = Permalink::active()->uniqid;
        $kamus = KamusHukum::translate()->whereIsActive(1)->findOrFail($id);
        $kamus->view_count += 1;
        $kamus->save();

        $menu = Menu::fe()->whereIsActive(1)->where('type', 'informasi-kamus-hukum')->first();
        $others = KamusHukum::translate()->whereIsActive(1)->where('id', '!=', $kamus->id)->inRandomOrder()->limit(3)->get();
        return view('dynamic.pages.documentlainnya-kamus-hukum-detail', compact('kamus', 'menu', 'others'));
    }

    public function getPeraturanHukum($menu)
    {
        $documents = Document::translate()->whereIsActive(1)->where('master_document_id', Document::PERATURAN);

        if (request()->query('search')) {
            $documents = $documents->where('title', 'like', '%'.request()->query('search').'%');
        }

        if (request()->query('rule_type')) {
            $documents = $documents->where('rule_type_id', request()->query('rule_type'));
        }

        if (request()->query('theme')) {
            $documents = $documents->where('rule_theme_id', request()->query('theme'));
        }

        if (request()->query('year')) {
            $documents = $documents->where('year', request()->query('year'));
        }
        
        $documents = $documents->orderBy('tanggal_penetapan', 'desc')->paginate(8);

        $rule_types = RuleType::whereIsActive(1)->get();
        $rule_themes = RuleTheme::whereIsActive(1)->get();
        $years = Document::select('year')
            ->whereIsActive(1)
            ->where('master_document_id', Document::PERATURAN)
            ->orderBy('year', 'desc')
            ->groupBy('year')
            ->get();
        
        return view('dynamic.pages.document-peraturan', compact('menu', 'documents', 'rule_types', 'rule_themes', 'years'));
    }

    public function getJurnalHukum($menu)
    {
        $documents = Document::translate()->whereIsActive(1)->where('master_document_id', Document::JURNAL);

        if (request()->query('search')) {
            $documents = $documents->where('title', 'like', '%'.request()->query('search').'%');
        }

        if (request()->query('year')) {
            $documents = $documents->where('tahun_terbit', request()->query('year'));
        }
        
        $documents = $documents->orderBy('updated_at', 'desc')->orderBy('created_at', 'desc')->orderBy('id', 'desc')->paginate(12);

        $years = Document::select('tahun_terbit')
            ->whereIsActive(1)
            ->where('master_document_id', Document::JURNAL)
            ->orderBy('tahun_terbit', 'desc')
            ->groupBy('tahun_terbit')
            ->get();
        
        return view('dynamic.pages.document-jurnal', compact('menu', 'documents', 'years'));
    }

    public function getKlipingHukum($menu)
    {
        $documents = Document::translate()->whereIsActive(1)->where('master_document_id', Document::KLIPING);

        if (request()->query('search')) {
            $documents = $documents->where('title', 'like', '%'.request()->query('search').'%');
        }

        if (request()->query('year')) {
            $documents = $documents->where('tahun_terbit', request()->query('year'));
        }
        
        $documents = $documents->orderBy('updated_at', 'desc')->orderBy('created_at', 'desc')->orderBy('id', 'desc')->paginate(12);

        $years = Document::select('tahun_terbit')
            ->whereIsActive(1)
            ->where('master_document_id', Document::KLIPING)
            ->orderBy('tahun_terbit', 'desc')
            ->groupBy('tahun_terbit')
            ->get();
        
        return view('dynamic.pages.document-kliping', compact('menu', 'documents', 'years'));
    }

    public function getMajalahHukum($menu)
    {
        $documents = Document::translate()->whereIsActive(1)->whereIn('master_document_id', [Document::MAJALAH, Document::JURNAL]);

        if (request()->query('search')) {
            $documents = $documents->where('title', 'like', '%'.request()->query('search').'%');
        }

        if (request()->query('year')) {
            $documents = $documents->where('tahun_terbit', request()->query('year'));
        }
        
        $documents = $documents->orderBy('updated_at', 'desc')->orderBy('created_at', 'desc')->orderBy('id', 'desc')->paginate(12);

        $years = Document::select('tahun_terbit')
            ->whereIsActive(1)
            ->whereIn('master_document_id', [Document::MAJALAH, Document::JURNAL])
            ->orderBy('tahun_terbit', 'desc')
            ->groupBy('tahun_terbit')
            ->get();
        
        return view('dynamic.pages.document-article', compact('menu', 'documents', 'years'));
    }

    public function getPutusanHukum($menu, $courtType = null)
    {
        $court = $courtType ?: request()->query('court');
        $query = Document::translate()->whereIsActive(1)->where('master_document_id', Document::PUTUSAN);

        if ($court) {
            $court = strtoupper(trim($court));
            if ($court === 'MAHKAMAH-AGUNG' || $court === 'MA') {
                $query->where(function($q) {
                    $q->where('documents.court_type', 'MA')
                      ->orWhere('documents_lang.jenis_peradilan', 'like', '%Mahkamah Agung%')
                      ->orWhere('documents_lang.singkatan_peradilan', 'MA');
                });
                $court = 'MA';
            } elseif ($court === 'MAHKAMAH-KONSTITUSI' || $court === 'MK') {
                $query->where(function($q) {
                    $q->where('documents.court_type', 'MK')
                      ->orWhere('documents_lang.jenis_peradilan', 'like', '%Mahkamah Konstitusi%')
                      ->orWhere('documents_lang.singkatan_peradilan', 'MK');
                });
                $court = 'MK';
            }
        }

        if (request()->query('search')) {
            $search = request()->query('search');
            $query->where(function($q) use ($search) {
                $q->where('documents_lang.title', 'like', '%'.$search.'%')
                  ->orWhere('documents.no_putusan', 'like', '%'.$search.'%')
                  ->orWhere('documents_lang.intro', 'like', '%'.$search.'%')
                  ->orWhere('documents_lang.subjek', 'like', '%'.$search.'%')
                  ->orWhere('documents_lang.bidang_hukum', 'like', '%'.$search.'%')
                  ->orWhere('documents_lang.pokok_perkara', 'like', '%'.$search.'%')
                  ->orWhere('documents_lang.pemohon', 'like', '%'.$search.'%');
            });
        }

        if (request()->query('no_putusan')) {
            $query->where('documents.no_putusan', 'like', '%'.request()->query('no_putusan').'%');
        }

        if (request()->query('year')) {
            $yearVal = request()->query('year');
            $query->where(function($q) use ($yearVal) {
                $q->whereYear('documents.tanggal_dibacakan', $yearVal)
                  ->orWhere('documents.year', $yearVal);
            });
        }

        if (request()->query('sort') == 'oldest') {
            $query->orderBy('documents.updated_at', 'asc')->orderBy('documents.created_at', 'asc');
        } else {
            $query->orderBy('documents.updated_at', 'desc')->orderBy('documents.created_at', 'desc')->orderBy('documents.id', 'desc');
        }
        
        $documents = $query->paginate(8);

        $years = Document::selectRaw('COALESCE(year, YEAR(tanggal_dibacakan)) as year')
            ->whereIsActive(1)
            ->where('master_document_id', Document::PUTUSAN)
            ->whereNotNull('tanggal_dibacakan')
            ->distinct()
            ->orderBy('year', 'desc')
            ->get();

        return view('dynamic.pages.document-putusan', compact('menu', 'documents', 'years', 'court'));
    }

    public function getPutusanHukumRoute()
    {
        $menu = Menu::fe()->whereIsActive(1)->where('type', 'putusan-hukum')->first() ?? Menu::find(16) ?? Menu::first();
        return $this->getPutusanHukum($menu, null);
    }

    public function getPutusanMa()
    {
        $menu = Menu::fe()->whereIsActive(1)->where('type', 'putusan-hukum')->first() ?? Menu::find(16) ?? Menu::first();
        return $this->getPutusanHukum($menu, 'MA');
    }

    public function getPutusanMk()
    {
        $menu = Menu::fe()->whereIsActive(1)->where('type', 'putusan-hukum')->first() ?? Menu::find(16) ?? Menu::first();
        return $this->getPutusanHukum($menu, 'MK');
    }

    public function getMonografiHukum($menu)
    {
        if (!\Illuminate\Support\Facades\Cache::has('jdih_monografi_thumb_2026_v1')) {
            try {
                Document::syncMonografiThumbnails2026();
                \Illuminate\Support\Facades\Cache::forever('jdih_monografi_thumb_2026_v1', true);
            } catch (\Throwable $e) {
                \Log::warning('syncMonografiThumbnails2026 failed: ' . $e->getMessage());
            }
        }

        Document::deactivateOrphanRegulasiDocuments();
        $groupIds = Document::monografiGroupMasterIds();
        $documents = Document::translate()
            ->whereIsActive(1)
            ->whereIn('master_document_id', $groupIds)
            ->withoutOrphanRegulasi();

        if (request()->query('search')) {
            $documents = $documents->where('title', 'like', '%'.request()->query('search').'%');
        }

        if (request()->query('year')) {
            $yr = request()->query('year');
            $documents = $documents->where(function ($q) use ($yr) {
                $q->where('documents.tahun_terbit', $yr)
                  ->orWhere('documents.year', $yr)
                  ->orWhereRaw('YEAR(documents.date) = ?', [$yr]);
            });
        }
        
        $documents = $documents->orderBy('updated_at', 'desc')->orderBy('created_at', 'desc')->orderBy('id', 'desc')->paginate(12);

        $years = Document::selectRaw("COALESCE(NULLIF(tahun_terbit, ''), NULLIF(year, ''), YEAR(date)) as tahun_terbit")
            ->whereIsActive(1)
            ->whereIn('master_document_id', $groupIds)
            ->whereRaw("COALESCE(NULLIF(tahun_terbit, ''), NULLIF(year, ''), YEAR(date)) IS NOT NULL")
            ->distinct()
            ->orderByRaw("COALESCE(NULLIF(tahun_terbit, ''), NULLIF(year, ''), YEAR(date)) DESC")
            ->get();
        
        return view('dynamic.pages.document-monografi', compact('menu', 'documents', 'years'));
    }

    public function getNaskahHukum($menu)
    {
        $documents = Document::translate()->whereIsActive(1)->where('master_document_id', Document::NASKAH);

        if (request()->query('search')) {
            $documents = $documents->where('title', 'like', '%'.request()->query('search').'%');
        }

        if (request()->query('year')) {
            $documents = $documents->whereYear('tanggal_berlaku', request()->query('year'));
        }
        
        $documents = $documents->orderBy('tanggal_berlaku', 'desc')->orderBy('id', 'desc')->paginate(8);

        $years = Document::selectRaw('YEAR(tanggal_berlaku) as year')
            ->whereIsActive(1)
            ->where('master_document_id', Document::NASKAH)
            ->distinct()
            ->orderBy('year', 'desc')
            ->get();

        return view('dynamic.pages.document-naskah', compact('menu', 'documents', 'years'));
    }

    public function getPeraturanTerjemahan($menu)
    {
        $documents = Document::translate()
            ->whereIsActive(1)
            ->where(function($query) {
                $query->where('master_document_id', Document::PERATURAN_TERJEMAHAN)
                    ->orWhere(function($sub) {
                        $sub->whereIn('master_document_id', [Document::PERATURAN, Document::PERATURAN_TERJEMAHAN])
                            ->where('has_translation', 1);
                    });
            });

        if ($search = request()->query('search')) {
            $documents = $documents->where(function($q) use ($search) {
                $q->where('title', 'like', '%'.$search.'%')
                  ->orWhere('translation_title', 'like', '%'.$search.'%')
                  ->orWhere('no_peraturan', 'like', '%'.$search.'%')
                  ->orWhere('translation_no_peraturan', 'like', '%'.$search.'%');
            });
        }

        if ($year = request()->query('year')) {
            $documents = $documents->where('year', $year);
        }

        if ($ruleType = request()->query('rule_type')) {
            $documents = $documents->where('rule_type_id', $ruleType);
        }
        
        $documents = $documents->orderBy('tanggal_penetapan', 'desc')->orderBy('id', 'desc')->paginate(8);

        $years = Document::select('year')
            ->whereIsActive(1)
            ->where(function($query) {
                $query->where('master_document_id', Document::PERATURAN_TERJEMAHAN)
                    ->orWhere(function($sub) {
                        $sub->whereIn('master_document_id', [Document::PERATURAN, Document::PERATURAN_TERJEMAHAN])
                            ->where('has_translation', 1);
                    });
            })
            ->whereNotNull('year')
            ->orderBy('year', 'desc')
            ->groupBy('year')
            ->get();
        
        $rule_types = \App\Models\RuleType::whereIsActive(1)->orderBy('id', 'asc')->get();

        return view('dynamic.pages.document-peraturan-terjemahan', compact('menu', 'documents', 'years', 'rule_types'));
    }

    public function getProgramPenyusunanPuu($menu)
    {
        $isEn = app()->getLocale() === 'en';
        og::set(
            'title',
            $isEn ? 'Legislation Drafting Program' : 'Program Penyusunan PUU'
        );
        og::set(
            'description',
            $isEn
                ? 'Legislation Drafting Program of the Coordinating Ministry for Food Affairs of the Republic of Indonesia'
                : 'Program Penyusunan Peraturan Perundang-Undangan Kementerian Koordinator Bidang Pangan Republik Indonesia'
        );

        $documents = Document::translate()->whereIsActive(1)->where('master_document_id', Document::PROGRAM_PENYUSUNAN);

        if (request()->query('search')) {
            $documents = $documents->where('title', 'like', '%'.request()->query('search').'%');
        }

        if (request()->query('year')) {
            $documents = $documents->where('year', request()->query('year'));
        }

        $documents = $documents->orderBy('tanggal_penetapan', 'desc')->orderBy('id', 'desc')->paginate(8);
        $years = Document::select('year')
            ->whereIsActive(1)
            ->where('master_document_id', Document::PROGRAM_PENYUSUNAN)
            ->whereNotNull('year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->get();

        return view('dynamic.pages.document-program-penyusunan', compact('menu', 'documents', 'years'));
    }

    public function getNaskahAkademik($menu)
    {
        // Otomatis tarik harmon_naskah_urgensi dari e-Regulasi yang belum tersinkron ke NASKAH_AKADEMIK
        \App\Models\Regulasi::whereNotNull('harmon_naskah_urgensi')
            ->where('harmon_naskah_urgensi', '!=', '')
            ->doesntHave('naskahUrgensiDocument')
            ->get()
            ->each(function ($reg) {
                $reg->syncNaskahUrgensiDocument();
            });

        $baseQuery = Document::translate()
            ->whereIsActive(1)
            ->where('master_document_id', Document::NASKAH_AKADEMIK);

        if (request()->query('search')) {
            $search = request()->query('search');
            $baseQuery->where('documents_lang.title', 'like', '%' . $search . '%');
        }

        if (request()->query('year')) {
            $baseQuery->where('documents.year', request()->query('year'));
        }

        $documents = $baseQuery
            ->orderByRaw('COALESCE(documents.tanggal_penetapan, documents.date, DATE(documents.created_at)) DESC')
            ->orderBy('documents.id', 'desc')
            ->paginate(8);

        $years = Document::whereIsActive(1)
            ->where('master_document_id', Document::NASKAH_AKADEMIK)
            ->whereNotNull('year')
            ->select('year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->get();

        return view('dynamic.pages.document-naskah-akademik', compact('menu', 'documents', 'years'));
    }

    private function syncAnalisisEvaluasi2026(): void
    {
        try {
            $items = [
                [
                    'slug' => 'analisis-dan-evaluasi-penyusunan-peraturan-presiden-nomor-113-tahun-2025-tentang-perubahan-atas-peraturan-presiden-nomor-6-tahun-2025-tentang-tata-kelola-pupuk-bersubsidi',
                    'title' => 'Analisis dan Evaluasi Penyusunan Peraturan Presiden Nomor 113 Tahun 2025 tentang Perubahan atas Peraturan Presiden Nomor 6 Tahun 2025 tentang Tata Kelola Pupuk Bersubsidi',
                    'legacy_titles' => [
                        'Analisis Dan Evaluasi Penyusunan Peraturan Presiden Nomor 113 Tahun 2025 tentang Perubahan atas Peraturan Presiden Nomor 6 Tahun 2025 tentang Tata Kelola Pupuk Bersubsidi',
                    ],
                    'date' => '2026-08-24',
                    'year' => 2026,
                    'periode_evaluasi' => '2026',
                    'tempat_terbit' => 'Jakarta',
                    'teu' => 'Tim Anev Pupuk',
                    'unit_penanggungjawab' => 'Biro Hukum dan Kerja Sama, Kemenko Bidang Pangan',
                    'pdf' => 'pdf/anev/anev-perpres-113-tahun-2025-pupuk.pdf',
                    'pdf_name' => 'Anev Perpres Nomor 113 Tahun 2025',
                    'subjek' => 'ANALISIS DAN EVALUASI - TATA KELOLA PUPUK BERSUBSIDI - PERPRES NOMOR 113 TAHUN 2025',
                    'metode_evaluasi' => 'Dimensi Kejelasan Rumusan & Efektivitas Pelaksanaan Peraturan Perundang-undangan (Pedoman Anev BPHN)',
                    'intro' => '<p>Analisis dan Evaluasi terhadap Peraturan Presiden Nomor 113 Tahun 2025 tentang Perubahan atas Peraturan Presiden Nomor 6 Tahun 2025 tentang Tata Kelola Pupuk Bersubsidi, khususnya terkait koordinasi Sistem Informasi Pupuk Bersubsidi yang terintegrasi (Pasal 15 ayat (3)) serta tata cara penagihan, verifikasi penyaluran, dan pemeriksaan pembayaran Pupuk Bersubsidi (Pasal 14B ayat (1), ayat (4), dan ayat (7)).</p>',
                    'kesimpulan' => '<p>Secara umum pengaturan mengenai Tata Kelola Pupuk Bersubsidi telah sesuai dengan ketentuan peraturan perundang-undangan, namun diperlukan pedoman koordinasi terkait Sistem Informasi Pupuk Bersubsidi yang terintegrasi, penegasan tahapan verifikasi penagihan dan definisi pemeriksa yang berwenang, serta penyesuaian peraturan pelaksana mengenai tata cara penagihan dan pembayaran pupuk bersubsidi.</p>',
                    'rekomendasi' => '<p>1. Koordinasi lebih lanjut antara Asisten Deputi Pengelolaan Sarana dan Prasarana Produksi Pertanian, Kementerian Pertanian, dan unit kerja terkait di Kemenko Bidang Pangan dalam penyusunan pedoman koordinasi Sistem Informasi Pupuk Bersubsidi yang terintegrasi;<br>2. Perbaikan rumusan norma pada Pasal 14B ayat (1) agar tidak menimbulkan ambiguitas objek verifikasi serta penegasan definisi pemeriksa yang berwenang pada Pasal 14B ayat (4); dan<br>3. Penyusunan atau penyesuaian pengaturan lebih lanjut mengenai Tata Cara Penagihan dan Pembayaran Pupuk Bersubsidi sebagaimana diamanatkan Pasal 14B ayat (7).</p>',
                    'tindak_lanjut' => 'Sudah ditindaklanjuti',
                    'peraturan_tindak_lanjut' => '-',
                    'related_document_id' => 34,
                    'related_peraturan_ids' => [34, 30],
                ],
                [
                    'slug' => 'analisis-dan-evaluasi-peraturan-presiden-nomor-109-tahun-2025-tentang-penanganan-sampah-perkotaan-melalui-pengolahan-sampah-menjadi-energi-terbarukan-berbasis-teknologi-ramah-lingkungan',
                    'title' => 'Analisis dan Evaluasi Peraturan Presiden Nomor 109 Tahun 2025 tentang Penanganan Sampah Perkotaan Melalui Pengolahan Sampah Menjadi Energi Terbarukan Berbasis Teknologi Ramah Lingkungan',
                    'legacy_titles' => [
                        'Laporan Hasil Analisis dan Evaluasi (Anev) terhadap Peraturan Presiden Nomor 109 Tahun 2025 tentang Penanganan Sampah Perkotaan Melalui Pengolahan Sampah Menjadi Energi Terbarukan Berbasis Teknologi Ramah Lingkungan',
                    ],
                    'date' => '2026-08-27',
                    'year' => 2026,
                    'periode_evaluasi' => '2026',
                    'tempat_terbit' => 'Jakarta',
                    'teu' => 'Tim Anev Perpres PSEL (Biro Hukum dan Kerja Sama)',
                    'unit_penanggungjawab' => 'Biro Hukum dan Kerja Sama & Asisten Deputi Ekonomi Sirkuler dan Dampak Lingkungan',
                    'pdf' => 'pdf/anev/anev-perpres-109-tahun-2025-psel.pdf',
                    'pdf_name' => 'Anev Perpres Nomor 109 Tahun 2025',
                    'subjek' => 'ANALISIS DAN EVALUASI - PENANGANAN SAMPAH PERKOTAAN (PSEL) - PERPRES NOMOR 109 TAHUN 2025',
                    'metode_evaluasi' => 'Dimensi Efektivitas Pelaksanaan, Disharmoni Pengaturan, Kejelasan Rumusan, dan Ketepatan Jenis PUU (Pedoman Anev BPHN)',
                    'intro' => '<p>Analisis dan Evaluasi terhadap Peraturan Presiden Nomor 109 Tahun 2025 tentang Penanganan Sampah Perkotaan Melalui Pengolahan Sampah Menjadi Energi Terbarukan Berbasis Teknologi Ramah Lingkungan (PSEL), mencakup 6 pokok temuan terkait syarat minimum volume sampah 1.000 ton/hari, mekanisme pemanfaatan lahan BMN/D, kriteria permasalahan teknis di luar kendali BUPP PSEL, dukungan perizinan, insentif fiskal/non-fiskal, dan ketepatan materi muatan Perpres.</p>',
                    'kesimpulan' => '<p>Berdasarkan hasil analisis dan evaluasi terhadap Peraturan Presiden Nomor 109 Tahun 2025, meskipun terdapat 6 (enam) temuan normatif dan implementatif, untuk saat ini direkomendasikan tetap dipertahankan karena Perpres dimaksud baru mulai berlaku pada 10 Oktober 2025 dan memerlukan waktu untuk mengevaluasi implementasi serta efektivitas pelaksanaannya secara lebih objektif.</p>',
                    'rekomendasi' => '<p>Direkomendasikan tetap dipertahankan disertai tindak lanjut koordinasi oleh Asisten Deputi Ekonomi Sirkuler dan Dampak Lingkungan bersama Kementerian Lingkungan Hidup (KLH), Kementerian Dalam Negeri, dan K/L terkait mengenai: (1) fasilitasi kerja sama antar Pemda terkait pemenuhan volume sampah 1.000 ton/hari; (2) penyesuaian mekanisme pemanfaatan lahan BMN/D menjadi sewa atau BGS/BSG; (3) penegasan kriteria permasalahan teknis di luar kendali BUPP PSEL; (4) penyusunan daftar perizinan dan penyederhanaannya; serta (5) pemetaan daftar PUU terkait insentif fiskal dan non-fiskal PSEL.</p>',
                    'tindak_lanjut' => 'Sudah ditindaklanjuti',
                    'peraturan_tindak_lanjut' => '-',
                    'related_document_id' => 32,
                    'related_peraturan_ids' => [32],
                ],
                [
                    'slug' => 'analisis-dan-evaluasi-regulasi-terkait-dari-masing-masing-tema-kebijakan-pupuk-psel-dan-garam-serta-forum-group-discussion-analisis-dan-evaluasi-peraturan-perundang-undangan',
                    'title' => 'Analisis dan Evaluasi Regulasi Terkait dari Masing-Masing Tema Kebijakan (Pupuk, PSEL, dan Garam) serta Forum Group Discussion Analisis dan Evaluasi Peraturan Perundang-Undangan',
                    'legacy_titles' => [
                        'Laporan Kegiatan Rapat Finalisasi Dokumen Analisis dan Evaluasi Regulasi Terkait dari Masing-Masing Tema Kebijakan (Pupuk, PSEL, dan Garam) serta Forum Group Discussion Analisis dan Evaluasi Peraturan Perundang-Undangan',
                    ],
                    'date' => '2026-08-27',
                    'year' => 2026,
                    'periode_evaluasi' => '2026',
                    'tempat_terbit' => 'Bogor',
                    'teu' => 'Biro Hukum dan Kerja Sama & Biro Manajemen Kinerja, Data, dan Informasi',
                    'unit_penanggungjawab' => 'Biro Hukum dan Kerja Sama, Kemenko Bidang Pangan',
                    'pdf' => 'pdf/anev/laporan-fgd-anev-bogor-2026-08-27.pdf',
                    'pdf_name' => 'Anev Regulasi (Pupuk, PSEL, dan Garam) & FGD Anev PUU',
                    'subjek' => 'ANALISIS DAN EVALUASI - FGD ANEV REGULASI - PUPUK BERSUBSIDI, GARAM, DAN PSEL',
                    'metode_evaluasi' => 'Focus Group Discussion (FGD) & Matriks 6 Dimensi Penilaian Anev BPHN',
                    'intro' => '<p>Analisis dan Evaluasi Regulasi serta Focus Group Discussion (FGD) Analisis dan Evaluasi Peraturan Perundang-Undangan di Bogor pada 27 Agustus 2026 atas tiga kebijakan strategis, yaitu Tata Kelola Pupuk Bersubsidi (Perpres Nomor 6 Tahun 2025 jo. Perpres Nomor 113 Tahun 2025), Percepatan Pembangunan Pergaraman Nasional (Perpres Nomor 17 Tahun 2025 jo. Permenko Pangan Nomor 3 Tahun 2025), dan Pengelolaan Sampah Perkotaan/PSEL (Perpres Nomor 109 Tahun 2025), bersama narasumber BPHN Kementerian Hukum dan Fakultas Hukum Universitas Padjadjaran.</p>',
                    'kesimpulan' => '<p>Hasil Analisis dan Evaluasi masing-masing kedeputian diselaraskan dengan perspektif lintas regulasi untuk mengidentifikasi potensi disharmoni, tumpang tindih, dan kekosongan pengaturan. Disepakati bahwa hasil Anev menjadi rujukan penggantian Peraturan Presiden apabila jumlah pasal yang direvisi lebih dari 50%, atau perubahan pasal tertentu apabila kurang dari 50%.</p>',
                    'rekomendasi' => '<p>1. Penyelarasan matriks dan bukti dukung Anev pada tiga tema kebijakan (Pupuk Bersubsidi, Pergaraman Nasional, dan PSEL);<br>2. Pemisahan secara tegas antara rekomendasi perubahan regulasi, pembentukan peraturan pelaksanaan, perbaikan tata kelola/koordinasi, dan langkah kebijakan/nonregulasi; serta<br>3. Pertimbangan penerapan mekanisme evaluasi berkala (review clause) pada regulasi strategis lintas sektor di lingkungan Kemenko Bidang Pangan.</p>',
                    'tindak_lanjut' => 'Sudah ditindaklanjuti',
                    'peraturan_tindak_lanjut' => 'Permenko Bidang Pangan Nomor 3 Tahun 2025',
                    'related_document_id' => 31,
                    'related_peraturan_ids' => [34, 30, 31, 18, 32],
                ],
                [
                    'slug' => 'analisis-dan-evaluasi-peraturan-menteri-koordinator-bidang-pangan-nomor-1-tahun-2024-tentang-susunan-organisasi-dan-tata-kerja-kementerian-koordinator-bidang-pangan',
                    'title' => 'Analisis dan Evaluasi Peraturan Menteri Koordinator Bidang Pangan Nomor 1 Tahun 2024 tentang Susunan Organisasi dan Tata Kerja Kementerian Koordinator Bidang Pangan',
                    'legacy_titles' => [],
                    'date' => '2026-11-01',
                    'year' => 2026,
                    'periode_evaluasi' => 'Semester II 2026',
                    'tempat_terbit' => 'Jakarta',
                    'teu' => 'Biro Hukum dan Kerja Sama & Biro Sumber Daya Manusia dan Organisasi',
                    'unit_penanggungjawab' => 'Biro Sumber Daya Manusia dan Organisasi, Kemenko Bidang Pangan',
                    'pdf' => 'pdf/anev/anev-permenko-1-tahun-2024-otk.pdf',
                    'pdf_name' => 'Anev Permenko Pangan Nomor 1 Tahun 2024 tentang OTK',
                    'subjek' => 'ANALISIS DAN EVALUASI - ORGANISASI DAN TATA KERJA (OTK) - PERMENKO NOMOR 1 TAHUN 2024',
                    'metode_evaluasi' => 'Dimensi Efektivitas Pelaksanaan, Disharmoni Pengaturan, Pancasila, dan Kejelasan Rumusan',
                    'intro' => '<p>Analisis dan Evaluasi terhadap Peraturan Menteri Koordinator Bidang Pangan Nomor 1 Tahun 2024 tentang Organisasi dan Tata Kerja Kementerian Koordinator Bidang Pangan, meliputi evaluasi atas Pasal 4 huruf h (efektivitas sinkronisasi, koordinasi, dan evaluasi kebijakan pangan lintas K/L), Pasal 7 (pengaturan jabatan Wakil Menteri Koordinator sesuai Perpres Nomor 147 Tahun 2024), serta Pasal 11 dan Pasal 21 (pemisahan Biro Keuangan dan BMN dengan Biro Umum dan Hubungan Masyarakat).</p>',
                    'kesimpulan' => '<p>Struktur organisasi lama yang menggabungkan fungsi keuangan, BMN, pengadaan, kerumahtanggaan, dan komunikasi dalam satu biro menimbulkan beban rentang kendali dan potensi disharmoni kewenangan, sehingga diperlukan penataan ulang susunan organisasi Sekretariat melalui perubahan Pasal 11 dan Pasal 21 agar lebih efektif, efisien, dan akuntabel.</p>',
                    'rekomendasi' => '<p>1. Perubahan Pasal 11 dan Pasal 21 Permenko Nomor 1 Tahun 2024 melalui pemisahan fungsi Biro Keuangan dan BMN serta Biro Umum dan Hubungan Masyarakat;<br>2. Penyusunan SOP, Analisis Jabatan (Anjab), dan Analisis Beban Kerja (ABK) serta penguatan pengaturan hubungan kerja antarbiro sebagai tindak lanjut perubahan struktur organisasi; dan<br>3. Penyusunan pedoman teknis pemantauan dan evaluasi kebijakan pangan lintas Kementerian/Lembaga.</p>',
                    'tindak_lanjut' => 'Sudah ditindaklanjuti',
                    'peraturan_tindak_lanjut' => 'Peraturan Menteri Koordinator Bidang Pangan Nomor 1 Tahun 2026 & Nomor 8 Tahun 2026',
                    'related_document_id' => 22,
                    'related_peraturan_ids' => [22, 38, 64],
                ],
            ];

            foreach ($items as $row) {
                $srcPath = public_path($row['pdf']);
                $destRel = 'upload/pdf/' . basename($row['pdf']);
                $destPath = storage_path('app/' . $destRel);
                if (file_exists($srcPath) && !file_exists($destPath)) {
                    @mkdir(dirname($destPath), 0755, true);
                    @copy($srcPath, $destPath);
                }
            }

            // Bersihkan duplikat Analisis dan Evaluasi (pertahankan 1 dokumen unik per judul/pdf)
            $allAnev = Document::where('master_document_id', Document::ANALISIS_EVALUASI)
                ->orderBy('id', 'asc')
                ->get();
            $seenKeys = [];
            foreach ($allAnev as $aDoc) {
                $aTitle = trim((string) \DB::table('documents_lang')->where('base_id', $aDoc->id)->where('lang', 'id')->value('title'));
                $dedupKey = mb_strtolower($aDoc->pdf ?: $aTitle);
                if ($dedupKey !== '' && isset($seenKeys[$dedupKey])) {
                    \DB::table('permalinks')->whereIn('module', ['puu-analisis-evaluasi', 'analisis-evaluasi', 'anev-puu'])->where('uniqid', (string) $aDoc->id)->delete();
                    \DB::table('documents_lang')->where('base_id', $aDoc->id)->delete();
                    \DB::table('document_metadata_values')->where('document_id', $aDoc->id)->delete();
                    \DB::table('document_relations')->where('source_document_id', $aDoc->id)->orWhere('related_document_id', $aDoc->id)->delete();
                    $aDoc->delete();
                } elseif ($dedupKey !== '') {
                    $seenKeys[$dedupKey] = $aDoc->id;
                }
            }

            foreach ($items as $row) {
                try {
                    $matchTitles = array_merge([$row['title']], $row['legacy_titles'] ?? []);
                    $existingDocId = \DB::table('documents')
                        ->join('documents_lang', 'documents.id', '=', 'documents_lang.base_id')
                        ->where('documents.master_document_id', Document::ANALISIS_EVALUASI)
                        ->where('documents_lang.lang', 'id')
                        ->where(function ($q) use ($row, $matchTitles) {
                            $q->where('documents.pdf', $row['pdf'])
                              ->orWhereIn('documents_lang.title', $matchTitles);
                        })
                        ->orderBy('documents.id', 'asc')
                        ->value('documents.id');

                    $isNew = false;
                    $doc = $existingDocId ? Document::find($existingDocId) : null;
                    if (!$doc) {
                        $isNew = true;
                        $doc = new Document;
                        $doc->master_document_id = Document::ANALISIS_EVALUASI;
                        $doc->related_document_id = $row['related_document_id'];
                        $doc->date = $row['date'];
                        $doc->tanggal_penetapan = $row['date'];
                        $doc->year = (string) $row['year'];
                        $doc->periode_evaluasi = $row['periode_evaluasi'];
                        $doc->tempat_penetapan = $row['tempat_terbit'];
                        $doc->pdf = $row['pdf'];
                        $doc->is_active = 1;
                        $doc->status_berlaku = 1;
                        $doc->view_count = 0;
                        $doc->download_pdf_count = 0;
                        $doc->save();
                    } else {
                        // Hanya lengkapi kolom yang masih kosong agar edit manual dari Admin tidak tertimpa
                        $dirty = false;
                        if (empty($doc->related_document_id)) { $doc->related_document_id = $row['related_document_id']; $dirty = true; }
                        if (empty($doc->date)) { $doc->date = $row['date']; $dirty = true; }
                        if (empty($doc->tanggal_penetapan)) { $doc->tanggal_penetapan = $row['date']; $dirty = true; }
                        if (empty($doc->year) || $doc->year === '2025') { $doc->year = (string) $row['year']; $dirty = true; }
                        if (empty($doc->periode_evaluasi) || $doc->periode_evaluasi === '2025') { $doc->periode_evaluasi = $row['periode_evaluasi']; $dirty = true; }
                        if (empty($doc->tempat_penetapan)) { $doc->tempat_penetapan = $row['tempat_terbit']; $dirty = true; }
                        if (empty($doc->pdf) || $doc->pdf === 'upload/pdf/ND Hasil Anev Perpres Nomor 113 Tahun 2025.pdf') { $doc->pdf = $row['pdf']; $dirty = true; }
                        if ($dirty) {
                            $doc->save();
                        }
                    }

                    foreach (['id', 'en'] as $lang) {
                        $existingLang = \DB::table('documents_lang')
                            ->where('base_id', $doc->id)
                            ->where('lang', $lang)
                            ->first();

                        $currentTitle = $existingLang ? trim((string) $existingLang->title) : '';
                        $shouldUpdateTitle = $isNew
                            || $currentTitle === ''
                            || in_array($currentTitle, $row['legacy_titles'] ?? [], true)
                            || stripos($currentTitle, 'Laporan ') === 0;

                        if (!$existingLang) {
                            \DB::table('documents_lang')->insert([
                                'base_id' => $doc->id,
                                'lang' => $lang,
                                'title' => $row['title'],
                                'teu' => $row['teu'],
                                'unit_pemrakarsa' => $row['unit_penanggungjawab'],
                                'intro' => $row['intro'],
                                'metode_evaluasi' => $row['metode_evaluasi'],
                                'kesimpulan' => $row['kesimpulan'],
                                'rekomendasi' => $row['rekomendasi'],
                                'pdf_name' => $row['pdf_name'],
                                'bahasa' => 'Indonesia',
                                'bidang_hukum' => 'Hukum Administrasi Negara',
                                'subjek' => $row['subjek'],
                            ]);
                        } else {
                            $langUpdates = [];
                            if ($shouldUpdateTitle) {
                                $langUpdates['title'] = $row['title'];
                            }
                            if (empty($existingLang->teu)) { $langUpdates['teu'] = $row['teu']; }
                            if (empty($existingLang->unit_pemrakarsa)) { $langUpdates['unit_pemrakarsa'] = $row['unit_penanggungjawab']; }
                            if (empty($existingLang->intro) || stripos((string) $existingLang->intro, '<p>Laporan ') === 0 || stripos((string) $existingLang->intro, '<p>Lembar Kerja ') === 0) {
                                $langUpdates['intro'] = $row['intro'];
                            }
                            if (empty($existingLang->metode_evaluasi)) { $langUpdates['metode_evaluasi'] = $row['metode_evaluasi']; }
                            if (empty($existingLang->kesimpulan)) { $langUpdates['kesimpulan'] = $row['kesimpulan']; }
                            if (empty($existingLang->rekomendasi)) { $langUpdates['rekomendasi'] = $row['rekomendasi']; }
                            if (empty($existingLang->pdf_name) || stripos((string) $existingLang->pdf_name, 'Laporan ') === 0 || stripos((string) $existingLang->pdf_name, 'Lembar Kerja ') === 0) {
                                $langUpdates['pdf_name'] = $row['pdf_name'];
                            }
                            if (empty($existingLang->bahasa)) { $langUpdates['bahasa'] = 'Indonesia'; }
                            if (empty($existingLang->bidang_hukum)) { $langUpdates['bidang_hukum'] = 'Hukum Administrasi Negara'; }
                            if (empty($existingLang->subjek)) { $langUpdates['subjek'] = $row['subjek']; }

                            if (!empty($langUpdates)) {
                                \DB::table('documents_lang')
                                    ->where('base_id', $doc->id)
                                    ->where('lang', $lang)
                                    ->update($langUpdates);
                            }
                        }

                        $existingPerm = \DB::table('permalinks')
                            ->where('module', 'puu-analisis-evaluasi')
                            ->where('uniqid', (string) $doc->id)
                            ->where('lang', $lang)
                            ->first();

                        if (!$existingPerm || $shouldUpdateTitle) {
                            $finalTitle = $shouldUpdateTitle ? $row['title'] : ($currentTitle ?: $row['title']);
                            $baseSlug = \Illuminate\Support\Str::limit(\Illuminate\Support\Str::slug($finalTitle), 190, '');
                            $targetSlug = $lang === 'en' ? ($baseSlug . '-en') : $baseSlug;
                            \DB::table('permalinks')->updateOrInsert(
                                ['module' => 'puu-analisis-evaluasi', 'uniqid' => (string) $doc->id, 'lang' => $lang],
                                [
                                    'permalink' => $targetSlug,
                                    'label' => \Illuminate\Support\Str::limit($finalTitle, 250, ''),
                                    'description' => strip_tags($row['intro']),
                                    'searchable' => $finalTitle . ' ' . $row['subjek'],
                                    'is_active' => 1,
                                    'updated_at' => now(),
                                ]
                            );
                        }
                    }

                    // Isi CMS Dynamic Metadata (field_id 35..46 untuk master_document_id = 11) hanya jika belum diisi atau masih '-'
                    $metaMap = [
                        35 => 'Analisis dan Evaluasi PUU',
                        36 => '-',
                        37 => $row['tempat_terbit'],
                        38 => $row['unit_penanggungjawab'],
                        39 => (string) $row['year'],
                        40 => '-',
                        41 => $row['subjek'],
                        42 => 'Indonesia',
                        43 => 'Hukum Administrasi Negara',
                        44 => '-',
                        45 => $row['tindak_lanjut'],
                        46 => $row['peraturan_tindak_lanjut'],
                    ];
                    foreach ($metaMap as $fieldId => $val) {
                        try {
                            $curMeta = \DB::table('document_metadata_values')
                                ->where('document_id', $doc->id)
                                ->where('field_id', $fieldId)
                                ->value('value');
                            if ($curMeta === null || $curMeta === '' || $curMeta === '-' || $curMeta === 'Laporan Analisis dan Evaluasi PUU') {
                                \DB::table('document_metadata_values')->updateOrInsert(
                                    ['document_id' => $doc->id, 'field_id' => $fieldId],
                                    ['value' => $val, 'created_at' => now(), 'updated_at' => now()]
                                );
                            }
                        } catch (\Throwable $eMeta) {}
                    }

                    // Hubungkan Peraturan Terkait di document_relations
                    if (!empty($row['related_peraturan_ids'])) {
                        foreach ($row['related_peraturan_ids'] as $relPeraturanId) {
                            try {
                                \App\Models\DocumentRelation::firstOrCreate(
                                    [
                                        'source_document_id' => $doc->id,
                                        'related_document_id' => $relPeraturanId,
                                        'category' => 'peraturan_terkait',
                                    ],
                                    [
                                        'relationship_type' => 'terkait',
                                        'is_external' => false,
                                        'note' => '',
                                    ]
                                );
                            } catch (\Throwable $eRel) {}
                        }
                    }
                } catch (\Throwable $eItem) {
                    \Log::warning('syncAnalisisEvaluasi2026 item failed: ' . $eItem->getMessage());
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('syncAnalisisEvaluasi2026 failed: ' . $e->getMessage());
        }
    }

    public function getAnalisisEvaluasi($menu)
    {
        $this->syncAnalisisEvaluasi2026();

        $documents = Document::translate()->whereIsActive(1)->where('master_document_id', Document::ANALISIS_EVALUASI);

        if (request()->query('search')) {
            $documents = $documents->where('title', 'like', '%'.request()->query('search').'%');
        }
        if (request()->query('year')) {
            $documents = $documents->where(function ($q) {
                $y = request()->query('year');
                $q->where('documents.year', $y)
                  ->orWhereRaw('YEAR(documents.date) = ?', [$y]);
            });
        }

        $documents = $documents->orderByRaw('COALESCE(documents.date, documents.tanggal_penetapan, DATE(documents.created_at)) DESC')
            ->orderBy('documents.id', 'desc')
            ->paginate(8);
        $years = Document::whereIsActive(1)
            ->where('master_document_id', Document::ANALISIS_EVALUASI)
            ->selectRaw('COALESCE(NULLIF(year, ""), YEAR(date)) as year')
            ->whereRaw('COALESCE(NULLIF(year, ""), YEAR(date)) IS NOT NULL')
            ->distinct()
            ->orderBy('year', 'desc')
            ->get();
        return view('dynamic.pages.document-analisis-evaluasi', compact('menu', 'documents', 'years'));
    }

    private function syncRisalahPembahasan2026(): void
    {
        try {
            $items = [
                [
                    'slug' => 'risalah-rapat-harmonisasi-r-permenko-bidang-pangan-tentang-tata-kerja-tim-terpadu-dan-tim-pelaksana-pengendalian-alih-fungsi-lahan-sawah',
                    'title' => 'Risalah Rapat Harmonisasi R-Permenko Bidang Pangan tentang Tata Kerja Tim Terpadu Pengendalian Alih Fungsi Lahan Sawah dan Tim Pelaksana Pengendalian Alih Fungsi Lahan Sawah',
                    'date' => '2026-03-05',
                    'year' => 2026,
                    'tempat_penetapan' => 'Jakarta',
                    'pihak_internal' => 'Kemenko Bidang Pangan, Kementerian Hukum, Kemenko Infrastruktur, Kemenko Perekonomian, Kemensetneg, Kementerian ATR/BPN, Kementan, Kemenhut, KLH, Bappenas, Kemendagri, Kemenkeu, BPS, BIG, dan KPK',
                    'teu' => 'Deputi Bidang Koordinasi Usaha Pangan dan Pertanian',
                    'unit_penanggungjawab' => 'Biro Hukum dan Kerja Sama',
                    'subjek' => 'Pengendalian Alih Fungsi Lahan Sawah (LSD)',
                    'pdf' => 'pdf/risalah/risalah-harmonisasi-permenko-afls-2026-03-05.pdf',
                    'pdf_name' => 'Risalah Pembahasan 2/2026',
                    'related_rancangan_id' => 171,
                    'related_peraturan_id' => 58,
                    'intro' => '<p>Rapat Harmonisasi Rancangan Peraturan Menteri Koordinator Bidang Pangan tentang Tata Kerja Tim Terpadu Pengendalian Alih Fungsi Lahan Sawah dan Tim Pelaksana Pengendalian Alih Fungsi Lahan Sawah yang dilaksanakan pada tanggal 5 Maret 2026 dan 9 Maret 2026 menindaklanjuti Surat Dinas Nomor PPE.PP.01.05-718 oleh Direktorat Jenderal Peraturan Perundang-undangan Kementerian Hukum RI sebagai pelaksanaan Pasal 5 Peraturan Presiden Nomor 4 Tahun 2026.</p>',
                    'rekomendasi' => '<p>Disepakati rumusan ruang lingkup tata kerja Tim Terpadu dan Tim Pelaksana Pengendalian Alih Fungsi Lahan Sawah yang meliputi koordinasi pelaksanaan dan verifikasi penetapan, sinkronisasi hasil verifikasi peta Lahan Sawah yang Dilindungi (LSD), pengusulan dan penetapan peta LSD, pemberian insentif, pemberdayaan LSD, serta pemantauan dan evaluasi.</p>',
                ],
                [
                    'slug' => 'risalah-rapat-harmonisasi-r-permenko-bidang-pangan-tentang-tata-naskah-dinas',
                    'title' => 'Risalah Rapat Harmonisasi R-Permenko Bidang Pangan tentang Tata Naskah Dinas di Lingkungan Kementerian Koordinator Bidang Pangan',
                    'date' => '2026-04-29',
                    'year' => 2026,
                    'tempat_penetapan' => 'Bogor',
                    'pihak_internal' => 'Seluruh Biro, Inspektorat, Sekretariat Deputi, dan Pejabat Fungsional Arsiparis di Lingkungan Kementerian Koordinator Bidang Pangan',
                    'teu' => 'Biro Umum dan Hubungan Masyarakat / Biro Hukum dan Kerja Sama',
                    'unit_penanggungjawab' => 'Biro Hukum dan Kerja Sama',
                    'subjek' => 'Tata Naskah Dinas Kementerian Koordinator Bidang Pangan',
                    'pdf' => 'pdf/risalah/risalah-harmonisasi-permenko-tata-naskah-dinas-2026-04-29.pdf',
                    'pdf_name' => 'Risalah Pembahasan 3/2026',
                    'related_rancangan_id' => 183,
                    'related_peraturan_id' => 61,
                    'intro' => '<p>Rapat Pembahasan Harmonisasi dan Finalisasi Rancangan Peraturan Menteri Koordinator Bidang Pangan tentang Tata Naskah Dinas di Lingkungan Kementerian Koordinator Bidang Pangan dilaksanakan pada tanggal 29–30 April 2026 berdasarkan Surat Dinas Nomor 191/KA.01.00/2026 guna menyeragamkan pedoman administrasi persuratan dan pengelolaan arsip di seluruh unit kerja.</p>',
                    'rekomendasi' => '<p>Disepakati pedoman Tata Naskah Dinas yang mengatur jenis dan format naskah dinas, kewenangan penandatanganan, penggunaan kode klasifikasi arsip, pembedaan penggunaan memorandum dan nota dinas, serta penerapan template seragam melalui aplikasi Srikandi di seluruh unit kerja Kemenko Bidang Pangan.</p>',
                ],
                [
                    'slug' => 'risalah-rapat-harmonisasi-r-permenko-bidang-pangan-tentang-piagam-pengawasan-intern',
                    'title' => 'Risalah Rapat Harmonisasi R-Permenko Bidang Pangan tentang Piagam Pengawasan Intern Kementerian Koordinator Bidang Pangan',
                    'date' => '2026-05-04',
                    'year' => 2026,
                    'tempat_penetapan' => 'Jakarta',
                    'pihak_internal' => 'Inspektorat Kemenko Bidang Pangan, Biro Hukum dan Kerja Sama Kemenko Bidang Pangan, dan Direktorat Jenderal Peraturan Perundang-undangan Kementerian Hukum',
                    'teu' => 'Inspektorat Kementerian Koordinator Bidang Pangan',
                    'unit_penanggungjawab' => 'Biro Hukum dan Kerja Sama',
                    'subjek' => 'Piagam Pengawasan Intern (Internal Audit Charter)',
                    'pdf' => 'pdf/risalah/risalah-harmonisasi-permenko-piagam-pengawasan-intern-2026-05-04.pdf',
                    'pdf_name' => 'Risalah Pembahasan 4/2026',
                    'related_rancangan_id' => 172,
                    'related_peraturan_id' => 59,
                    'intro' => '<p>Rapat Harmonisasi Rancangan Peraturan Menteri Koordinator Bidang Pangan tentang Piagam Pengawasan Intern Kementerian Koordinator Bidang Pangan dilaksanakan pada Senin, 4 Mei 2026 berdasarkan Surat Dinas Nomor B-54/INS.M.PANGAN/UND/04/2025 untuk memperkuat fungsi pengawasan intern pemerintah (APIP) yang kompeten, independen, objektif, dan akuntabel.</p>',
                    'rekomendasi' => '<p>Harmonisasi dinyatakan selesai dengan penyempurnaan konsiderans Menimbang serta penyesuaian lampiran mengenai kedudukan, peran, kewenangan, kode etik, dan penilaian berkala Inspektorat sesuai Standar Audit Intern Pemerintah Indonesia.</p>',
                ],
                [
                    'slug' => 'risalah-rapat-harmonisasi-r-permenko-bidang-pangan-tentang-keterlibatan-tim-koordinasi-penyelenggaraan-program-makan-bergizi-gratis',
                    'title' => 'Risalah Rapat Harmonisasi R-Permenko Bidang Pangan tentang Keterlibatan Tim Koordinasi Penyelenggaraan Program Makan Bergizi Gratis',
                    'date' => '2026-05-11',
                    'year' => 2026,
                    'tempat_penetapan' => 'Bogor',
                    'pihak_internal' => 'Kemenko Bidang Pangan, Kemenko PMK, Kemenko Pemberdayaan Masyarakat, Kementerian Hukum, Kemensetneg, Kemendagri, Kementerian Keuangan, Kementerian PPN/Bappenas, Kementerian PANRB, dan Badan Gizi Nasional',
                    'teu' => 'Deputi Bidang Koordinasi Keterjangkauan dan Keamanan Pangan',
                    'unit_penanggungjawab' => 'Biro Hukum dan Kerja Sama',
                    'subjek' => 'Koordinasi Penyelenggaraan Program Makan Bergizi Gratis (MBG)',
                    'pdf' => 'pdf/risalah/risalah-harmonisasi-permenko-tim-koordinasi-mbg-2026-05-11.pdf',
                    'pdf_name' => 'Risalah Pembahasan 5/2026',
                    'related_rancangan_id' => 173,
                    'related_peraturan_id' => 60,
                    'intro' => '<p>Rapat Pengharmonisasian Rancangan Peraturan Menteri Koordinator Bidang Pangan tentang Keterlibatan Tim Koordinasi Penyelenggaraan Program Makan Bergizi Gratis dilaksanakan pada Senin, 11 Mei 2026 di Bogor menindaklanjuti Surat Undangan Direktorat Jenderal Peraturan Perundang-undangan Kementerian Hukum Nomor PPE.PP.01.05.1508.</p>',
                    'rekomendasi' => '<p>Disepakati pengaturan mekanisme sinkronisasi, koordinasi, pemantauan, evaluasi, serta pelaporan Tim Koordinasi Penyelenggaraan Program Makan Bergizi Gratis lintas kementerian/lembaga dan pemerintah daerah.</p>',
                ],
                [
                    'slug' => 'risalah-rapat-harmonisasi-r-permenko-bidang-pangan-tentang-perubahan-kedua-atas-permenko-nomor-1-tahun-2024-tentang-organisasi-dan-tata-kerja',
                    'title' => 'Risalah Rapat Harmonisasi R-Permenko Bidang Pangan tentang Perubahan Kedua atas Peraturan Menteri Koordinator Bidang Pangan Nomor 1 Tahun 2024 tentang Organisasi dan Tata Kerja Kementerian Koordinator Bidang Pangan',
                    'date' => '2026-09-08',
                    'year' => 2026,
                    'tempat_penetapan' => 'Jakarta',
                    'pihak_internal' => 'Kementerian Koordinator Bidang Pangan, Kementerian Hukum, Kementerian PANRB, dan Badan Kepegawaian Negara',
                    'teu' => 'Biro Sumber Daya Manusia dan Organisasi / Biro Hukum dan Kerja Sama',
                    'unit_penanggungjawab' => 'Biro Hukum dan Kerja Sama',
                    'subjek' => 'Perubahan Kedua Organisasi dan Tata Kerja Kemenko Bidang Pangan',
                    'pdf' => 'pdf/risalah/risalah-harmonisasi-permenko-perubahan-kedua-otk-2026-09-08.pdf',
                    'pdf_name' => 'Risalah Pembahasan 6/2026',
                    'related_rancangan_id' => 184,
                    'related_peraturan_id' => 64,
                    'intro' => '<p>Rapat Harmonisasi Rancangan Peraturan Menteri Koordinator Bidang Pangan tentang Perubahan Kedua atas Peraturan Menteri Koordinator Bidang Pangan Nomor 1 Tahun 2024 tentang Organisasi dan Tata Kerja Kementerian Koordinator Bidang Pangan dilaksanakan di Jakarta pada tanggal 8 September 2026 menindaklanjuti surat Direktorat Jenderal Peraturan Perundang-undangan Kementerian Hukum Nomor PPE.PP.01.05-3173.</p>',
                    'rekomendasi' => '<p>Disepakati penyempurnaan struktur organisasi dan tata kerja Kemenko Bidang Pangan yang mencakup penegasan tugas dan kewenangan Wakil Menteri Koordinator, konsistensi pembagian fungsi antarunit kerja, serta kesesuaian nomenklatur berdasarkan persetujuan Menteri PANRB.</p>',
                ],
                [
                    'slug' => 'risalah-rapat-harmonisasi-r-permenko-bidang-pangan-tentang-pemberian-tunjangan-kinerja-pegawai',
                    'title' => 'Risalah Rapat Harmonisasi R-Permenko Bidang Pangan tentang Perubahan atas Peraturan Menteri Koordinator Bidang Pangan Nomor 4 Tahun 2025 tentang Pelaksanaan Pemberian Tunjangan Kinerja bagi Pegawai di Lingkungan Kementerian Koordinator Bidang Pangan',
                    'date' => '2026-09-11',
                    'year' => 2026,
                    'tempat_penetapan' => 'Jakarta',
                    'pihak_internal' => 'Kementerian Koordinator Bidang Pangan, Kementerian Hukum, Kementerian Keuangan, Kementerian PANRB, dan Badan Kepegawaian Negara',
                    'teu' => 'Biro Sumber Daya Manusia dan Organisasi',
                    'unit_penanggungjawab' => 'Biro Hukum dan Kerja Sama',
                    'subjek' => 'Pelaksanaan Pemberian Tunjangan Kinerja Pegawai',
                    'pdf' => 'pdf/risalah/risalah-harmonisasi-permenko-tunjangan-kinerja-2026-09-11.pdf',
                    'pdf_name' => 'Risalah Pembahasan 7/2026',
                    'related_rancangan_id' => 176,
                    'related_peraturan_id' => 63,
                    'intro' => '<p>Rapat Harmonisasi Rancangan Peraturan Menteri Koordinator Bidang Pangan tentang Perubahan atas Peraturan Menteri Koordinator Bidang Pangan Nomor 4 Tahun 2025 tentang Pelaksanaan Pemberian Tunjangan Kinerja bagi Pegawai di Lingkungan Kementerian Koordinator Bidang Pangan dilaksanakan pada tanggal 11 September 2026 menindaklanjuti surat Direktorat Jenderal Peraturan Perundang-undangan Kementerian Hukum Nomor PPE.PP.01.05-3254.</p>',
                    'rekomendasi' => '<p>Disepakati penyesuaian ketentuan pemberian dan pembayaran tunjangan kinerja di lingkungan Kementerian Koordinator Bidang Pangan sehubungan dengan perkembangan struktur kelembagaan dan pengangkatan Wakil Menteri Koordinator Bidang Pangan.</p>',
                ],
            ];

            // Pastikan dokumen #185 yang sudah ada memiliki year=2025 dan tanggal_penetapan=2025-12-31
            \DB::table('documents')
                ->where('id', 185)
                ->where('master_document_id', Document::RISALAH_PEMBAHASAN)
                ->update([
                    'year' => '2025',
                    'tanggal_penetapan' => '2025-12-31',
                ]);

            // Bersihkan duplikat Risalah Pembahasan (pertahankan 1 dokumen unik per judul/tanggal)
            $allRisalah = Document::where('master_document_id', Document::RISALAH_PEMBAHASAN)
                ->orderBy('id', 'asc')
                ->get();
            $seenKeys = [];
            foreach ($allRisalah as $rDoc) {
                $rTitle = trim((string) \DB::table('documents_lang')->where('base_id', $rDoc->id)->where('lang', 'id')->value('title'));
                $dedupKey = ($rDoc->date ?: '') . '|' . mb_strtolower($rTitle);
                if (isset($seenKeys[$dedupKey])) {
                    \DB::table('permalinks')->where('module', 'puu-risalah')->where('uniqid', (string) $rDoc->id)->delete();
                    \DB::table('documents_lang')->where('base_id', $rDoc->id)->delete();
                    \DB::table('document_metadata_values')->where('document_id', $rDoc->id)->delete();
                    \DB::table('document_relations')->where('source_document_id', $rDoc->id)->orWhere('related_document_id', $rDoc->id)->delete();
                    $rDoc->delete();
                } else {
                    $seenKeys[$dedupKey] = $rDoc->id;
                }
            }

            foreach ($items as $row) {
                try {
                    $existingDocId = \DB::table('documents')
                        ->join('documents_lang', 'documents.id', '=', 'documents_lang.base_id')
                        ->where('documents.master_document_id', Document::RISALAH_PEMBAHASAN)
                        ->where('documents_lang.lang', 'id')
                        ->where(function ($q) use ($row) {
                            $q->where('documents.pdf', $row['pdf'])
                              ->orWhere('documents_lang.title', $row['title']);
                        })
                        ->orderBy('documents.id', 'asc')
                        ->value('documents.id');

                    $isNew = false;
                    $doc = $existingDocId ? Document::find($existingDocId) : null;
                    if (!$doc) {
                        $isNew = true;
                        $doc = new Document;
                        $doc->master_document_id = Document::RISALAH_PEMBAHASAN;
                        $doc->related_document_id = $row['related_rancangan_id'];
                        $doc->date = $row['date'];
                        $doc->tanggal_penetapan = $row['date'];
                        $doc->year = (string) $row['year'];
                        $doc->tempat_penetapan = $row['tempat_penetapan'];
                        $doc->pihak_internal = $row['pihak_internal'];
                        $doc->pdf = $row['pdf'];
                        $doc->is_active = 1;
                        $doc->status_berlaku = 1;
                        $doc->view_count = 0;
                        $doc->download_pdf_count = 0;
                        $doc->save();
                    }

                    foreach (['id', 'en'] as $lang) {
                        $existingLang = \DB::table('documents_lang')
                            ->where('base_id', $doc->id)
                            ->where('lang', $lang)
                            ->first();
                        if (!$existingLang) {
                            \DB::table('documents_lang')->insert([
                                'base_id' => $doc->id,
                                'lang' => $lang,
                                'title' => $row['title'],
                                'teu' => $row['teu'],
                                'intro' => $row['intro'],
                                'rekomendasi' => $row['rekomendasi'],
                                'pdf_name' => $row['pdf_name'],
                                'bahasa' => 'Indonesia',
                                'bidang_hukum' => 'Hukum Administrasi',
                                'subjek' => $row['subjek'],
                                'unit_pemrakarsa' => $row['unit_penanggungjawab'],
                            ]);
                        }

                        $existingPerm = \DB::table('permalinks')
                            ->where('module', 'puu-risalah')
                            ->where('uniqid', (string) $doc->id)
                            ->where('lang', $lang)
                            ->first();
                        if (!$existingPerm) {
                            $baseSlug = \Illuminate\Support\Str::limit($row['slug'], 190, '');
                            $targetSlug = $lang === 'en' ? ($baseSlug . '-en') : $baseSlug;
                            \DB::table('permalinks')->updateOrInsert(
                                ['module' => 'puu-risalah', 'uniqid' => (string) $doc->id, 'lang' => $lang],
                                [
                                    'permalink' => $targetSlug,
                                    'label' => \Illuminate\Support\Str::limit($row['title'], 250, ''),
                                    'description' => strip_tags($row['intro']),
                                    'searchable' => $row['title'] . ' ' . $row['subjek'],
                                    'is_active' => 1,
                                    'updated_at' => now(),
                                ]
                            );
                        }
                    }

                    // Isi CMS Dynamic Metadata (field_id 48..57 untuk master_document_id = 12) hanya jika belum diisi
                    $metaMap = [
                        48 => 'Risalah Pembahasan PUU',
                        49 => '-',
                        50 => $row['tempat_penetapan'],
                        51 => $row['unit_penanggungjawab'],
                        52 => (string) $row['year'],
                        53 => '-',
                        54 => $row['subjek'],
                        55 => 'Indonesia',
                        56 => 'Hukum Administrasi',
                        57 => '-',
                    ];
                    foreach ($metaMap as $fieldId => $val) {
                        try {
                            $curMeta = \DB::table('document_metadata_values')
                                ->where('document_id', $doc->id)
                                ->where('field_id', $fieldId)
                                ->value('value');
                            if ($curMeta === null || $curMeta === '') {
                                \DB::table('document_metadata_values')->updateOrInsert(
                                    ['document_id' => $doc->id, 'field_id' => $fieldId],
                                    ['value' => $val, 'created_at' => now(), 'updated_at' => now()]
                                );
                            }
                        } catch (\Throwable $eMeta) {}
                    }

                    // Hubungkan Peraturan Terkait di document_relations
                    if (!empty($row['related_peraturan_id'])) {
                        try {
                            \App\Models\DocumentRelation::firstOrCreate(
                                [
                                    'source_document_id' => $doc->id,
                                    'related_document_id' => $row['related_peraturan_id'],
                                    'category' => 'peraturan_terkait',
                                ],
                                [
                                    'relationship_type' => 'terkait',
                                    'is_external' => false,
                                    'note' => '',
                                ]
                            );
                        } catch (\Throwable $eRel) {}
                    }
                } catch (\Throwable $eItem) {
                    \Log::warning('syncRisalahPembahasan2026 item failed: ' . $eItem->getMessage());
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('syncRisalahPembahasan2026 failed: ' . $e->getMessage());
        }
    }

    public function getRisalahPembahasan($menu)
    {
        $this->syncRisalahPembahasan2026();

        $documents = Document::translate()->whereIsActive(1)->where('master_document_id', Document::RISALAH_PEMBAHASAN);

        if (request()->query('search')) {
            $documents = $documents->where('title', 'like', '%'.request()->query('search').'%');
        }
        if (request()->query('year')) {
            $documents = $documents->where(function ($q) {
                $y = request()->query('year');
                $q->where('documents.year', $y)
                  ->orWhereRaw('YEAR(documents.date) = ?', [$y]);
            });
        }
        
        $documents = $documents->orderByRaw('COALESCE(documents.date, documents.tanggal_penetapan, DATE(documents.created_at)) DESC')
            ->orderBy('documents.id', 'desc')
            ->paginate(8);
        $years = Document::whereIsActive(1)
            ->where('master_document_id', Document::RISALAH_PEMBAHASAN)
            ->selectRaw('COALESCE(NULLIF(year, ""), YEAR(date)) as year')
            ->whereRaw('COALESCE(NULLIF(year, ""), YEAR(date)) IS NOT NULL')
            ->distinct()
            ->orderBy('year', 'desc')
            ->get();
        return view('dynamic.pages.document-risalah-pembahasan', compact('menu', 'documents', 'years'));
    }

    public function getKajianHukum($menu)
    {
        $documents = Document::translate()->whereIsActive(1)->where('master_document_id', Document::KAJIAN_HUKUM);

        if (request()->query('search')) {
            $documents = $documents->where('title', 'like', '%'.request()->query('search').'%');
        }
        
        $documents = $documents->orderBy('tanggal_penetapan', 'desc')->orderBy('id', 'desc')->paginate(8);
        $years = collect();
        return view('dynamic.pages.document-kajian-hukum', compact('menu', 'documents', 'years'));
    }

    public function getPartisipasiPublik($menu = null)
    {
        return app(\App\Http\Controllers\ERegulasi\PartisipasiPublikController::class)->index(request(), $menu);
    }

    public function getAksesibilitas($menu = null)
    {
        if (!$menu) {
            $menu = Menu::find(39) ?? Menu::fe()->whereIsActive(1)->where('type', 'aksesibilitas')->first() ?? Menu::first();
        }

        $videos = Gallery::translate()
            ->with('classifications')
            ->whereIsActive(1)
            ->where('type', 'video')
            ->whereHas('classifications', function ($q) {
                $q->where('code', 'aksesibilitas');
            });

        if (request()->query('search')) {
            $videos = $videos->where('title', 'like', '%' . request()->query('search') . '%');
        }

        if (request()->query('sort') === 'oldest') {
            $videos = $videos->orderBy('date', 'asc');
        } else {
            $videos = $videos->orderBy('sort_id', 'asc')->orderBy('date', 'desc');
        }

        $videos = $videos->paginate(6);

        return view('dynamic.pages.informasi-aksesibilitas', compact('menu', 'videos'));
    }

    public function getVideografis($menu)
    {
        return view('dynamic.pages.informasi-videografis', compact('menu'));
    }

    public function getRancanganPuu($menu)
    {
        try {
            \App\Models\Regulasi::doesntHave('document')->get()->each->syncToJdihDocument();
        } catch (\Throwable $e) {}

        $candidates = Document::translate()
            ->whereIsActive(1)
            ->where('master_document_id', Document::RANCANGAN_PUU)
            ->whereNotNull('documents.regulasi_id')
            ->whereHas('regulasi');

        if (request()->query('search')) {
            $candidates = $candidates->where('title', 'like', '%'.request()->query('search').'%');
        }

        if (request()->query('year')) {
            $candidates = $candidates->where('year', request()->query('year'));
        }

        if (request()->query('tahapan')) {
            $candidates = $candidates->where('tahapan_puu_id', request()->query('tahapan'));
        }

        $allCandidates = $candidates->with(['regulasi.partisipasiPublik'])->get();

        // Pastikan tiap judul rancangan hanya tampil 1x dengan tahapan/status update terakhir dari e-Regulasi
        $pickedByTitle = [];
        foreach ($allCandidates as $doc) {
            $reg = $doc->regulasi;
            if (!$reg) {
                continue;
            }

            $rawTitle = $doc->translated('title') ?: $reg->judul ?: '';
            $normTitle = mb_strtolower(trim(preg_replace('/\s+/', ' ', strip_tags($rawTitle))));
            if ($normTitle === '') {
                $normTitle = 'regulasi-' . $reg->id;
            }

            $stageRank = $reg->stagePriority();
            $updatedTs = $reg->updated_at ? $reg->updated_at->timestamp : 0;
            $regId = (int) $reg->id;

            if (!isset($pickedByTitle[$normTitle])) {
                $pickedByTitle[$normTitle] = $doc;
            } else {
                $existingReg = $pickedByTitle[$normTitle]->regulasi;
                $exStage = $existingReg ? $existingReg->stagePriority() : 0;
                $exUpdated = ($existingReg && $existingReg->updated_at) ? $existingReg->updated_at->timestamp : 0;
                $exId = $existingReg ? (int) $existingReg->id : 0;

                $isNewer = ($stageRank > $exStage)
                    || ($stageRank === $exStage && $updatedTs > $exUpdated)
                    || ($stageRank === $exStage && $updatedTs === $exUpdated && $regId > $exId);

                if ($isNewer) {
                    $pickedByTitle[$normTitle] = $doc;
                }
            }
        }

        // Urutkan sesuai Daftar Pengajuan PUU (tanggal usulan terbaru -> status update terakhir -> id terbaru)
        $uniqueDocs = collect(array_values($pickedByTitle))->sort(function ($a, $b) {
            $regA = $a->regulasi;
            $regB = $b->regulasi;
            $dateA = $regA && $regA->tgl_usulan ? $regA->tgl_usulan->format('Y-m-d') : ($regA && $regA->created_at ? $regA->created_at->format('Y-m-d') : '1970-01-01');
            $dateB = $regB && $regB->tgl_usulan ? $regB->tgl_usulan->format('Y-m-d') : ($regB && $regB->created_at ? $regB->created_at->format('Y-m-d') : '1970-01-01');
            if ($dateA !== $dateB) {
                return strcmp($dateB, $dateA);
            }
            $updA = $regA && $regA->updated_at ? $regA->updated_at->timestamp : 0;
            $updB = $regB && $regB->updated_at ? $regB->updated_at->timestamp : 0;
            if ($updA !== $updB) {
                return $updB <=> $updA;
            }
            return ($regB->id ?? 0) <=> ($regA->id ?? 0);
        })->values();

        $perPage = 8;
        $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
        $documents = new \Illuminate\Pagination\LengthAwarePaginator(
            $uniqueDocs->forPage($currentPage, $perPage)->values(),
            $uniqueDocs->count(),
            $perPage,
            $currentPage,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        $years = Document::select('year')
            ->whereIsActive(1)
            ->where('master_document_id', Document::RANCANGAN_PUU)
            ->whereNotNull('documents.regulasi_id')
            ->whereHas('regulasi')
            ->whereNotNull('year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->get();

        return view('dynamic.pages.document-rancangan-puu', compact('menu', 'documents', 'years'));
    }
}
