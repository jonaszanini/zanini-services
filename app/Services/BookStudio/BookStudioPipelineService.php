<?php

namespace App\Services\BookStudio;

use App\Models\BookStudio\BsBook;
use App\Models\BookStudio\BsPipeline;
use App\Models\BookStudio\BsPipelineChecklistItem;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookStudioPipelineService
{
    public const GST_THRESHOLD_CAD = 30000.00;

    public const STAGES = [
        1 => [
            'number' => 1,
            'short' => '1. Criação Editorial',
            'title' => 'Etapa 1: Criação e Produção Editorial',
            'subtitle' => 'Integração com o estúdio de 32 páginas, consistência visual, página final e bônus PDF',
        ],
        2 => [
            'number' => 2,
            'short' => '2. ISBN & Registro',
            'title' => 'Etapa 2: Registro, ISBN e Conformidade (Canadá e EUA)',
            'subtitle' => 'ISBNs LAC gratuitos, Depósito Legal, regras de IA na Amazon KDP e teto GST/HST',
        ],
        3 => [
            'number' => 3,
            'short' => '3. Publicação Dual',
            'title' => 'Etapa 3: Publicação Dual (Amazon KDP + Lulu Direct) e Provas Físicas',
            'subtitle' => 'Brochura & E-book na KDP, Brochura & Capa Dura na Lulu Direct e provas físicas',
        ],
        4 => [
            'number' => 4,
            'short' => '4. Preços CAD$',
            'title' => 'Etapa 4: Estratégia de Preços e Calculadora de Margem (CAD$)',
            'subtitle' => 'Tabela CAD$ Standard/Premium/Capa Dura, pacotes de 1–3 livros, Stripe e ofertas',
        ],
        5 => [
            'number' => 5,
            'short' => '5. Lançamento 60d',
            'title' => 'Etapa 5: Plano de Lançamento de 60 Dias e Controle de ARC Team',
            'subtitle' => 'Cronograma em 3 fases, regras antifraude Amazon e gestão de avaliadores',
        ],
        6 => [
            'number' => 6,
            'short' => '6. Orgânico',
            'title' => 'Etapa 6: Playbook de Divulgação Orgânica (Onde e Como Divulgar)',
            'subtitle' => 'Reels/TikTok/Shorts, Pinterest, microinfluenciadores (5k–30k) e igrejas',
        ],
        7 => [
            'number' => 7,
            'short' => '7. Ads & Escala',
            'title' => 'Etapa 7: Painel de Ads e Investimento (Amazon Ads + Meta Ads)',
            'subtitle' => 'Sponsored Products para Livro 1, Meta Ads exclusivo para Pacote de 3 Livros e Pixel',
        ],
    ];

    public function defaultPricingConfig(): array
    {
        return [
            'stripe_pct' => 2.9,
            'stripe_fixed' => 0.30,
            'kdp_paperback_cad' => 19.90,
            'kdp_ebook_cad' => 6.99,
            'tiers' => [
                'standard_color' => [
                    'label' => 'Brochura Standard Color (Site Próprio)',
                    'print_cost' => 5.75,
                    'prices' => [
                        '1' => 19.90,
                        '2' => 35.90,
                        '3' => 47.90,
                    ],
                ],
                'premium_color' => [
                    'label' => 'Brochura Premium Color (Site Próprio)',
                    'print_cost' => 12.45,
                    'prices' => [
                        '1' => 24.90,
                        '2' => 44.90,
                        '3' => 59.90,
                    ],
                ],
                'hardcover_premium' => [
                    'label' => 'Capa Dura Premium (Exclusivo do Site)',
                    'print_cost' => 23.65,
                    'prices' => [
                        '1' => 36.90,
                        '2' => 67.90,
                        '3' => 89.90,
                    ],
                ],
            ],
        ];
    }

    public function defaultAdsConfig(): array
    {
        return [
            'amazon_daily_cad' => 20.00,
            'amazon_focus_book' => 'L01',
            'amazon_auto_campaign_id' => '',
            'amazon_exact_campaign_id' => '',
            'amazon_asin_campaign_id' => '',
            'meta_daily_cad' => 25.00,
            'meta_pixel_id' => '',
            'meta_ca_campaign_id' => '',
            'meta_us_campaign_id' => '',
            'meta_creative_url' => '',
        ];
    }

    /**
     * @return list<array{stage_number: int, phase_key: ?string, item_key: string, sort_order: int, title: string}>
     */
    public function checklistDefinitions(): array
    {
        return [
            // Etapa 1: Criação e Produção Editorial
            [
                'stage_number' => 1,
                'phase_key' => 'editorial',
                'item_key' => 's1_format_85x85_32p',
                'sort_order' => 1,
                'title' => 'Definir formato padrão da coleção: quadrado 8.5" x 8.5", 32 páginas (compatível com brochura na Amazon KDP e brochura/capa dura na Lulu).',
            ],
            [
                'stage_number' => 1,
                'phase_key' => 'editorial',
                'item_key' => 's1_narrative_structure',
                'sort_order' => 2,
                'title' => 'Validar estrutura narrativa: dilema ou medo infantil atual, passagem bíblica (Antigo Testamento ou época de Jesus) e ensinamento prático no retorno.',
            ],
            [
                'stage_number' => 1,
                'phase_key' => 'editorial',
                'item_key' => 's1_english_consistency',
                'sort_order' => 3,
                'title' => 'Revisar texto em inglês e consistência visual dos personagens nas 32 páginas.',
            ],
            [
                'stage_number' => 1,
                'phase_key' => 'editorial',
                'item_key' => 's1_final_value_page',
                'sort_order' => 4,
                'title' => 'Incluir página final de valor agregado: versículo bíblico, perguntas para conversa em família e oração curta.',
            ],
            [
                'stage_number' => 1,
                'phase_key' => 'editorial',
                'item_key' => 's1_qr_code_back_page',
                'sort_order' => 5,
                'title' => 'Inserir QR Code na última página (para compradores da Amazon) direcionando ao site próprio para baixar páginas de colorir gratuitas e conhecer o pacote de 3 livros e a versão em capa dura.',
            ],
            [
                'stage_number' => 1,
                'phase_key' => 'editorial',
                'item_key' => 's1_digital_bonus_pdf',
                'sort_order' => 6,
                'title' => 'Gerar bônus digital em PDF (caderno de atividades e páginas para colorir dos 3 livros + guia rápido para pais) para entrega imediata no pacote de 3 livros do site próprio.',
            ],

            // Etapa 2: Registro, ISBN e Conformidade (Canadá e EUA)
            [
                'stage_number' => 2,
                'phase_key' => 'compliance',
                'item_key' => 's2_lac_isbn_block',
                'sort_order' => 1,
                'title' => 'Solicitar bloco gratuito de ISBNs (10 ou 100 números) na Library and Archives Canada (LAC) (100% gratuito para residentes no Canadá, leva de 1 a 10 dias úteis).',
            ],
            [
                'stage_number' => 2,
                'phase_key' => 'compliance',
                'item_key' => 's2_assign_distinct_isbns',
                'sort_order' => 2,
                'title' => 'Atribuir 1 ISBN distinto para cada formato do livro (Brochura, Capa Dura e E-book).',
            ],
            [
                'stage_number' => 2,
                'phase_key' => 'compliance',
                'item_key' => 's2_lac_legal_deposit',
                'sort_order' => 3,
                'title' => 'Preparar envio obrigatório de 2 exemplares físicos para o programa gratuito de Depósito Legal (Legal Deposit) da LAC após a publicação.',
            ],
            [
                'stage_number' => 2,
                'phase_key' => 'compliance',
                'item_key' => 's2_kdp_ai_disclosure',
                'sort_order' => 4,
                'title' => 'Revisar conformidade de IA na Amazon KDP: preencher a declaração interna obrigatória de conteúdo assistido/gerado por IA ao subir na KDP e respeitar o limite de 3 novos títulos por dia.',
            ],
            [
                'stage_number' => 2,
                'phase_key' => 'compliance',
                'item_key' => 's2_gst_hst_monitoring',
                'sort_order' => 5,
                'title' => 'Monitorar faturamento anual acumulado no Canadá (alerta visual lembrando que acima de CAD$ 30.000 anuais o registro de GST/HST é obrigatório).',
            ],

            // Etapa 3: Publicação Dual e Provas Físicas
            [
                'stage_number' => 3,
                'phase_key' => 'publishing',
                'item_key' => 's3_upload_kdp_paperback_ebook',
                'sort_order' => 1,
                'title' => 'Subir arquivo final da Brochura e do E-book na Amazon KDP.',
            ],
            [
                'stage_number' => 3,
                'phase_key' => 'publishing',
                'item_key' => 's3_configure_lulu_stripe',
                'sort_order' => 2,
                'title' => 'Configurar os produtos na Lulu Direct (Brochura e Capa Dura) com seus respectivos ISBNs e SKUs vinculados ao checkout Stripe do site próprio.',
            ],
            [
                'stage_number' => 3,
                'phase_key' => 'publishing',
                'item_key' => 's3_order_lulu_proofs',
                'sort_order' => 3,
                'title' => 'Pedir 1 cópia de prova física na Lulu em Standard Color (60#) e 1 em Premium Color (80#) para comparar vivacidade das cores (especialmente cenas noturnas e tons quentes).',
            ],
            [
                'stage_number' => 3,
                'phase_key' => 'publishing',
                'item_key' => 's3_order_kdp_proof',
                'sort_order' => 4,
                'title' => 'Pedir 1 cópia de prova física na Amazon KDP.',
            ],
            [
                'stage_number' => 3,
                'phase_key' => 'publishing',
                'item_key' => 's3_choose_paper_two_options',
                'sort_order' => 5,
                'title' => 'Decidir nos bastidores o papel oficial da brochura do site (Standard Color para maior margem em anúncios, ou Premium Color caso o Standard fique opaco) e exibir ao cliente final apenas 2 opções simples: Paperback e Hardcover (Gift Edition).',
            ],
            [
                'stage_number' => 3,
                'phase_key' => 'publishing',
                'item_key' => 's3_record_real_videos_photos',
                'sort_order' => 6,
                'title' => 'Gravar vídeos reais com iluminação natural folheando os 3 livros físicos e tirar fotos em ambiente acolhedor (mesa de madeira, quarto infantil) para usar no site e nos anúncios.',
            ],

            // Etapa 4: Estratégia de Preços e Oferta
            [
                'stage_number' => 4,
                'phase_key' => 'pricing',
                'item_key' => 's4_two_selectors_page',
                'sort_order' => 1,
                'title' => 'Configurar na página de vendas apenas 2 seletores: Formato (Paperback pré-selecionado vs. Hardcover Gift Edition) e Pacote (1, 2 ou 3 Livros, com o Pacote de 3 pré-selecionado).',
            ],
            [
                'stage_number' => 4,
                'phase_key' => 'pricing',
                'item_key' => 's4_free_shipping_pack3',
                'sort_order' => 2,
                'title' => 'Configurar frete grátis ou reduzido exclusivamente no pacote de 3 livros.',
            ],
            [
                'stage_number' => 4,
                'phase_key' => 'pricing',
                'item_key' => 's4_auto_pdf_bonus_pack3',
                'sort_order' => 3,
                'title' => 'Vincular entrega automática do bônus digital em PDF no pacote de 3 livros.',
            ],
            [
                'stage_number' => 4,
                'phase_key' => 'pricing',
                'item_key' => 's4_kdp_pricing',
                'sort_order' => 4,
                'title' => 'Configurar preços na Amazon KDP: Brochura individual entre CAD$ 19,90 e CAD$ 21,90; E-book entre CAD$ 5,99 e CAD$ 7,99.',
            ],

            // Etapa 5: Plano de Lançamento de 60 Dias
            [
                'stage_number' => 5,
                'phase_key' => 'phase_1',
                'item_key' => 's5_p1_approve_proofs_media',
                'sort_order' => 1,
                'title' => 'Aprovar provas físicas e finalizar fotos e vídeos reais dos 3 livros.',
            ],
            [
                'stage_number' => 5,
                'phase_key' => 'phase_1',
                'item_key' => 's5_p1_vip_landing_page',
                'sort_order' => 2,
                'title' => 'Publicar página de captura (Lista VIP) oferecendo amostra digital ou kit de atividades bíblicas em troca de e-mail.',
            ],
            [
                'stage_number' => 5,
                'phase_key' => 'phase_1',
                'item_key' => 's5_p1_recruit_arc_team',
                'sort_order' => 3,
                'title' => 'Recrutar 20 a 30 avaliadores (ARC Team: pais cristãos, professores de escola dominical e famílias de homeschooling, começando por Ontário e Canadá e expandindo para os EUA).',
            ],
            [
                'stage_number' => 5,
                'phase_key' => 'phase_1',
                'item_key' => 's5_p1_send_arc_pdfs',
                'sort_order' => 4,
                'title' => 'Enviar PDF dos 3 livros para o ARC Team ler com os filhos.',
            ],
            [
                'stage_number' => 5,
                'phase_key' => 'phase_2',
                'item_key' => 's5_p2_open_dual_sales',
                'sort_order' => 5,
                'title' => 'Abrir vendas simultaneamente na Amazon KDP e no site próprio.',
            ],
            [
                'stage_number' => 5,
                'phase_key' => 'phase_2',
                'item_key' => 's5_p2_ebook_promo_099',
                'sort_order' => 6,
                'title' => 'Rodar promoção relâmpago do E-book na Amazon KDP por CAD$ 1,35 (US$ 0,99) durante 48 horas e avisar o ARC Team para que quem comprar ganhe o selo de Compra Verificada (Verified Purchase). Não colocar gratuito (CAD$ 0,00), pois não gera o selo.',
            ],
            [
                'stage_number' => 5,
                'phase_key' => 'phase_2',
                'item_key' => 's5_p2_vip_3_emails',
                'sort_order' => 7,
                'title' => 'Enviar sequência de 3 e-mails para a Lista VIP: Dia 1 (lançamento aberto com bônus), Dia 4 (como as histórias ajudam a vencer medos infantis), Dia 7 (último dia da condição especial do pacote de 3 livros).',
            ],
            [
                'stage_number' => 5,
                'phase_key' => 'phase_2',
                'item_key' => 's5_p2_target_15_20_reviews',
                'sort_order' => 8,
                'title' => 'Acompanhar meta mínima de 15 a 20 avaliações na Amazon antes de escalar anúncios.',
            ],
            [
                'stage_number' => 5,
                'phase_key' => 'phase_3',
                'item_key' => 's5_p3_weekly_ads_review',
                'sort_order' => 9,
                'title' => 'Revisar métricas semanais de anúncios, pausar criativos sem venda e aumentar verba nos vencedores.',
            ],
            [
                'stage_number' => 5,
                'phase_key' => 'phase_3',
                'item_key' => 's5_p3_seasonal_campaigns',
                'sort_order' => 10,
                'title' => 'Planejar campanhas sazonais de presente: Páscoa, Volta às Aulas de Homeschooling (agosto e setembro) e Natal (novembro e dezembro).',
            ],

            // Etapa 6: Playbook de Divulgação Orgânica
            [
                'stage_number' => 6,
                'phase_key' => 'organic',
                'item_key' => 's6_short_form_videos',
                'sort_order' => 1,
                'title' => 'Publicar vídeos curtos (Instagram Reels, TikTok e YouTube Shorts, 15–30s) focados na dor da rotina noturna mostrando o livro físico real sendo folheado.',
            ],
            [
                'stage_number' => 6,
                'phase_key' => 'organic',
                'item_key' => 's6_pinterest_daily_pins',
                'sort_order' => 2,
                'title' => 'Manter rotina de pins diários no Pinterest (Canadá e EUA) apontando para a página do pacote de 3 livros com as palavras-chave segmentadas.',
            ],
            [
                'stage_number' => 6,
                'phase_key' => 'organic',
                'item_key' => 's6_send_15_20_influencer_kits',
                'sort_order' => 3,
                'title' => 'Enviar o kit físico de 3 livros para 15 a 20 microinfluenciadores (5k a 30k seguidores) de maternidade cristã e homeschooling (Ontário/Canadá e EUA) em troca de Stories ou Reels.',
            ],
            [
                'stage_number' => 6,
                'phase_key' => 'organic',
                'item_key' => 's6_churches_ministries_outreach',
                'sort_order' => 4,
                'title' => 'Abordar igrejas locais e ministérios infantis em Ontário e no Canadá oferecendo kits de 3 livros com condição especial para salas de aula, aniversários e dedicação de bebês.',
            ],

            // Etapa 7: Painel de Ads e Investimento
            [
                'stage_number' => 7,
                'phase_key' => 'amazon_ads',
                'item_key' => 's7_amazon_camp1_auto',
                'sort_order' => 1,
                'title' => 'Campanha 1 (Automática) para descoberta de termos de busca.',
            ],
            [
                'stage_number' => 7,
                'phase_key' => 'amazon_ads',
                'item_key' => 's7_amazon_camp2_exact',
                'sort_order' => 2,
                'title' => 'Campanha 2 (Manual de Palavras Exatas) com termos copiáveis: christian picture books for kids, bible stories for bedtime, christian books about fear for kids, devotional books for young kids.',
            ],
            [
                'stage_number' => 7,
                'phase_key' => 'amazon_ads',
                'item_key' => 's7_amazon_camp3_asin',
                'sort_order' => 3,
                'title' => 'Campanha 3 (Segmentação por Produto / ASIN) mirando concorrentes como Good News for Little Hearts, Jesus Moments e The Jesus Storybook Bible.',
            ],
            [
                'stage_number' => 7,
                'phase_key' => 'meta_ads',
                'item_key' => 's7_meta_pixel_capi',
                'sort_order' => 4,
                'title' => 'Instalar e validar Pixel da Meta + API de Conversões no checkout do Stripe (evento Purchase).',
            ],
            [
                'stage_number' => 7,
                'phase_key' => 'meta_ads',
                'item_key' => 's7_meta_ca_us_adsets',
                'sort_order' => 5,
                'title' => 'Separar conjuntos de anúncios para Canadá e Estados Unidos (público: pais e mães de crianças de 3 a 8 anos com interesses em maternidade, literatura infantil, homeschooling e conteúdo cristão).',
            ],
            [
                'stage_number' => 7,
                'phase_key' => 'meta_ads',
                'item_key' => 's7_meta_natural_video_creative',
                'sort_order' => 6,
                'title' => 'Subir criativo principal: vídeo gravado no celular em luz natural mostrando os 3 livros na mão, destacando os medos que cada história resolve, folheando as páginas e finalizando com a oferta do pacote + bônus em PDF.',
            ],
        ];
    }

    public function ensureDefaultPipeline(): BsPipeline
    {
        $existing = BsPipeline::query()->orderBy('id')->first();
        if ($existing !== null) {
            $this->syncChecklistItems($existing);

            return $existing;
        }

        $firstBook = BsBook::query()->where('code', 'L01')->first();

        return $this->createPipeline([
            'slug' => 'lote-1-heart-peace',
            'name' => 'Lote 1 — Coleção 3 Livros (L01, L02, L03)',
            'scope_type' => 'bundle',
            'book_id' => $firstBook?->id,
            'book_codes' => ['L01', 'L02', 'L03'],
            'launch_target_date' => now()->addDays(21)->toDateString(),
        ]);
    }

    /**
     * @param  array{
     *     name: string,
     *     slug?: string,
     *     scope_type: string,
     *     book_id?: int|null,
     *     book_codes?: list<string>,
     *     launch_target_date?: string|null,
     *     annual_cad_revenue?: float|int|null
     * }  $attributes
     */
    public function createPipeline(array $attributes): BsPipeline
    {
        return DB::transaction(function () use ($attributes): BsPipeline {
            $baseSlug = Str::slug($attributes['slug'] ?? $attributes['name']);
            if ($baseSlug === '') {
                $baseSlug = 'pipeline';
            }
            $baseSlug = Str::limit($baseSlug, 54, '');
            $slug = $baseSlug;
            $suffix = 2;
            while (BsPipeline::query()->where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $suffix++;
            }

            $bookCodes = array_values(array_unique(array_filter(array_map(
                static fn ($code): string => strtoupper(trim((string) $code)),
                $attributes['book_codes'] ?? []
            ))));

            $bookId = $attributes['book_id'] ?? null;
            if ($bookId === null && count($bookCodes) > 0) {
                $bookId = BsBook::query()->where('code', $bookCodes[0])->value('id');
            }

            $pipeline = BsPipeline::query()->create([
                'slug' => $slug,
                'name' => trim($attributes['name']),
                'scope_type' => $attributes['scope_type'] === 'book' ? 'book' : 'bundle',
                'book_id' => $bookId,
                'book_codes_json' => $bookCodes,
                'launch_target_date' => $attributes['launch_target_date'] ?? null,
                'annual_cad_revenue' => (float) ($attributes['annual_cad_revenue'] ?? 0),
                'pricing_config_json' => $this->defaultPricingConfig(),
                'ads_config_json' => $this->defaultAdsConfig(),
                'active_stage' => 1,
            ]);

            $this->syncChecklistItems($pipeline);

            return $pipeline->fresh(['checklistItems', 'arcReviewers', 'outreachPartners']) ?? $pipeline;
        });
    }

    public function syncChecklistItems(BsPipeline $pipeline): void
    {
        $existingKeys = BsPipelineChecklistItem::query()
            ->where('pipeline_id', $pipeline->id)
            ->pluck('item_key')
            ->all();

        $existingMap = array_flip($existingKeys);
        $now = now();
        $toInsert = [];

        foreach ($this->checklistDefinitions() as $def) {
            if (isset($existingMap[$def['item_key']])) {
                continue;
            }

            $toInsert[] = [
                'pipeline_id' => $pipeline->id,
                'stage_number' => $def['stage_number'],
                'phase_key' => $def['phase_key'],
                'item_key' => $def['item_key'],
                'sort_order' => $def['sort_order'],
                'title' => $def['title'],
                'is_completed' => false,
                'completed_at' => null,
                'notes' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($toInsert !== []) {
            BsPipelineChecklistItem::query()->insert($toInsert);
        }
    }

    /**
     * Resolve the BsBook models linked to this pipeline (preserving order in book_codes_json).
     *
     * @return Collection<int, BsBook>
     */
    public function resolvePipelineBooks(BsPipeline $pipeline): Collection
    {
        $codes = array_values(array_filter(array_map(
            static fn ($c): string => strtoupper(trim((string) $c)),
            is_array($pipeline->book_codes_json) ? $pipeline->book_codes_json : []
        )));

        if ($codes === [] && $pipeline->book_id !== null) {
            $single = BsBook::query()->with('pages')->find($pipeline->book_id);

            return $single ? collect([$single]) : collect();
        }

        if ($codes === []) {
            return collect();
        }

        $booksByCode = BsBook::query()
            ->with('pages')
            ->whereIn('code', $codes)
            ->get()
            ->keyBy('code');

        return collect($codes)
            ->map(fn (string $code): ?BsBook => $booksByCode->get($code))
            ->filter()
            ->values();
    }

    /**
     * Replace the list of books linked to a pipeline while keeping book records untouched in the catalog.
     *
     * @param  array<int, string>  $bookCodes
     */
    public function syncPipelineBooks(BsPipeline $pipeline, array $bookCodes): BsPipeline
    {
        $normalized = array_values(array_unique(array_filter(array_map(
            static fn ($code): string => strtoupper(trim((string) $code)),
            $bookCodes
        ))));

        $idByCode = $normalized !== []
            ? BsBook::query()->whereIn('code', $normalized)->pluck('id', 'code')->all()
            : [];

        $validCodes = array_values(array_filter(
            $normalized,
            static fn (string $code): bool => isset($idByCode[$code])
        ));

        $pipeline->book_codes_json = $validCodes;
        $pipeline->book_id = count($validCodes) > 0 ? (int) $idByCode[$validCodes[0]] : null;
        $pipeline->save();

        return $pipeline;
    }

    public function attachBookToPipeline(BsPipeline $pipeline, BsBook $book): BsPipeline
    {
        $codes = $this->resolvePipelineBooks($pipeline)->pluck('code')->all();
        $codeUpper = strtoupper($book->code);

        if (! in_array($codeUpper, array_map('strtoupper', $codes), true)) {
            $codes[] = $codeUpper;
        }

        return $this->syncPipelineBooks($pipeline, $codes);
    }

    public function detachBookFromPipeline(BsPipeline $pipeline, BsBook $book): BsPipeline
    {
        $codeUpper = strtoupper($book->code);
        $codes = array_values(array_filter(
            $this->resolvePipelineBooks($pipeline)->pluck('code')->all(),
            static fn (string $code): bool => strtoupper($code) !== $codeUpper
        ));

        return $this->syncPipelineBooks($pipeline, $codes);
    }

    /**
     * Compute the 3 launch phases from the target launch date (Day 22 = Launch Day).
     *
     * @return array<string, array{key: string, label: string, days_range: string, start_date: ?string, end_date: ?string}>
     */
    public function computeLaunchPhases(?Carbon $targetDate): array
    {
        if ($targetDate === null) {
            return [
                'phase_1' => [
                    'key' => 'phase_1',
                    'label' => 'Fase 1: Preparação e Aquecimento',
                    'days_range' => 'Dias 1 a 21',
                    'start_date' => null,
                    'end_date' => null,
                ],
                'phase_2' => [
                    'key' => 'phase_2',
                    'label' => 'Fase 2: Semana de Lançamento',
                    'days_range' => 'Dias 22 a 30',
                    'start_date' => null,
                    'end_date' => null,
                ],
                'phase_3' => [
                    'key' => 'phase_3',
                    'label' => 'Fase 3: Escala e Sazonalidade',
                    'days_range' => 'Dias 31 a 60+',
                    'start_date' => null,
                    'end_date' => null,
                ],
            ];
        }

        $p1Start = $targetDate->copy()->subDays(21);
        $p1End = $targetDate->copy()->subDay();
        $p2Start = $targetDate->copy();
        $p2End = $targetDate->copy()->addDays(8);
        $p3Start = $targetDate->copy()->addDays(9);
        $p3End = $targetDate->copy()->addDays(38);

        return [
            'phase_1' => [
                'key' => 'phase_1',
                'label' => 'Fase 1: Preparação e Aquecimento',
                'days_range' => 'Dias 1 a 21',
                'start_date' => $p1Start->toDateString(),
                'end_date' => $p1End->toDateString(),
            ],
            'phase_2' => [
                'key' => 'phase_2',
                'label' => 'Fase 2: Semana de Lançamento',
                'days_range' => 'Dias 22 a 30',
                'start_date' => $p2Start->toDateString(),
                'end_date' => $p2End->toDateString(),
            ],
            'phase_3' => [
                'key' => 'phase_3',
                'label' => 'Fase 3: Escala e Sazonalidade',
                'days_range' => 'Dias 31 a 60+',
                'start_date' => $p3Start->toDateString(),
                'end_date' => $p3End->toDateString(),
            ],
        ];
    }

    /**
     * Compute overall and per-stage progress, active stage, ARC team counts, and partner kit counts.
     *
     * @return array<string, mixed>
     */
    public function computeSummary(BsPipeline $pipeline): array
    {
        $items = $pipeline->relationLoaded('checklistItems')
            ? $pipeline->checklistItems
            : $pipeline->checklistItems()->get();

        $totalItems = $items->count();
        $completedItems = $items->where('is_completed', true)->count();
        $overallPercent = $totalItems > 0 ? (int) round(($completedItems / $totalItems) * 100) : 0;

        $stageStats = [];
        $suggestedActiveStage = null;

        foreach (self::STAGES as $stageNum => $meta) {
            $stageItems = $items->where('stage_number', $stageNum);
            $stageTotal = $stageItems->count();
            $stageDone = $stageItems->where('is_completed', true)->count();
            $stagePct = $stageTotal > 0 ? (int) round(($stageDone / $stageTotal) * 100) : 0;

            if ($suggestedActiveStage === null && $stageDone < $stageTotal) {
                $suggestedActiveStage = $stageNum;
            }

            $stageStats[$stageNum] = [
                'number' => $stageNum,
                'short' => $meta['short'],
                'title' => $meta['title'],
                'subtitle' => $meta['subtitle'],
                'total' => $stageTotal,
                'completed' => $stageDone,
                'percent' => $stagePct,
                'is_complete' => $stageTotal > 0 && $stageDone === $stageTotal,
            ];
        }

        if ($suggestedActiveStage === null) {
            $suggestedActiveStage = 7;
        }

        $arcReviewers = $pipeline->relationLoaded('arcReviewers')
            ? $pipeline->arcReviewers
            : $pipeline->arcReviewers()->get();

        $partners = $pipeline->relationLoaded('outreachPartners')
            ? $pipeline->outreachPartners
            : $pipeline->outreachPartners()->get();

        return [
            'total_items' => $totalItems,
            'completed_items' => $completedItems,
            'overall_percent' => $overallPercent,
            'current_stage' => $suggestedActiveStage,
            'current_stage_label' => self::STAGES[$suggestedActiveStage]['short'] ?? ('Etapa ' . $suggestedActiveStage),
            'stages' => $stageStats,
            'arc_total' => $arcReviewers->count(),
            'arc_pdf_sent' => $arcReviewers->where('pdf_sent', true)->count(),
            'arc_reviewed' => $arcReviewers->where('reviewed_on_amazon', true)->count(),
            'arc_verified' => $arcReviewers->where('verified_purchase', true)->count(),
            'partners_total' => $partners->count(),
            'kits_sent' => $partners->where('kit_sent', true)->count(),
            'partners_posted' => $partners->where('posted_or_closed', true)->count(),
        ];
    }

    /**
     * Merge saved pricing config over defaults so missing keys never break UI calculations.
     */
    public function mergedPricingConfig(BsPipeline $pipeline): array
    {
        $defaults = $this->defaultPricingConfig();
        $saved = is_array($pipeline->pricing_config_json) ? $pipeline->pricing_config_json : [];

        $merged = [
            'stripe_pct' => (float) ($saved['stripe_pct'] ?? $defaults['stripe_pct']),
            'stripe_fixed' => (float) ($saved['stripe_fixed'] ?? $defaults['stripe_fixed']),
            'kdp_paperback_cad' => (float) ($saved['kdp_paperback_cad'] ?? $defaults['kdp_paperback_cad']),
            'kdp_ebook_cad' => (float) ($saved['kdp_ebook_cad'] ?? $defaults['kdp_ebook_cad']),
            'tiers' => [],
        ];

        foreach ($defaults['tiers'] as $tierKey => $tierDefaults) {
            $savedTier = is_array($saved['tiers'][$tierKey] ?? null) ? $saved['tiers'][$tierKey] : [];
            $savedPrices = is_array($savedTier['prices'] ?? null) ? $savedTier['prices'] : [];

            $merged['tiers'][$tierKey] = [
                'label' => $tierDefaults['label'],
                'print_cost' => (float) ($savedTier['print_cost'] ?? $tierDefaults['print_cost']),
                'prices' => [
                    '1' => (float) ($savedPrices['1'] ?? $tierDefaults['prices']['1']),
                    '2' => (float) ($savedPrices['2'] ?? $tierDefaults['prices']['2']),
                    '3' => (float) ($savedPrices['3'] ?? $tierDefaults['prices']['3']),
                ],
            ];
        }

        return $merged;
    }

    public function mergedAdsConfig(BsPipeline $pipeline): array
    {
        return array_merge(
            $this->defaultAdsConfig(),
            is_array($pipeline->ads_config_json) ? $pipeline->ads_config_json : []
        );
    }
}
