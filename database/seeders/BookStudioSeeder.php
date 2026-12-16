<?php

namespace Database\Seeders;

use App\Models\BookStudio\BsBook;
use App\Models\BookStudio\BsBookPage;
use Illuminate\Database\Seeder;

class BookStudioSeeder extends Seeder
{
    /**
     * Seed the isolated Book Studio catalog (12 books) and all 32 pages for L01.
     */
    public function run(): void
    {
        $books = [
            [
                'code' => 'L01',
                'series' => BsBook::SERIES_HEART_PEACE,
                'title' => 'Because Jesus Loves Me, I Can Be Brave!',
                'subtitle' => 'Medo do escuro/novo → Jesus Acalma a Tempestade (Marcos 4:35–41 NIrV)',
                'bible_reference' => 'Mark 4:35-41 (NIrV)',
                'interior_type' => 'standard_color',
                'print_cost_usd' => 4.00,
                'status' => 'in_progress',
            ],
            [
                'code' => 'L02',
                'series' => BsBook::SERIES_HEART_PEACE,
                'title' => 'Because Jesus Loves Me, I Have Peace Inside!',
                'subtitle' => 'Ansiedade/preocupação → A Paz que Jesus Dá (João 14:27 NIrV)',
                'bible_reference' => 'John 14:27 (NIrV)',
                'interior_type' => 'standard_color',
                'print_cost_usd' => 4.00,
                'status' => 'draft',
            ],
            [
                'code' => 'L03',
                'series' => BsBook::SERIES_HEART_PEACE,
                'title' => 'Because Jesus Loves Me, I Have a Grateful Heart!',
                'subtitle' => 'Ingratidão/reclamação → O Leproso Agradecido (Lucas 17:15–16 NIrV)',
                'bible_reference' => 'Luke 17:15-16 (NIrV)',
                'interior_type' => 'standard_color',
                'print_cost_usd' => 4.00,
                'status' => 'draft',
            ],
            [
                'code' => 'L04',
                'series' => BsBook::SERIES_HEART_PEACE,
                'title' => 'Because Jesus Loves Me, I Never Give Up!',
                'subtitle' => 'Desistir fácil → Perseverança e Ânimo em Cristo (Gálatas 6:9 NIrV)',
                'bible_reference' => 'Galatians 6:9 (NIrV)',
                'interior_type' => 'standard_color',
                'print_cost_usd' => 4.00,
                'status' => 'draft',
            ],
            [
                'code' => 'L05',
                'series' => BsBook::SERIES_HEART_PEACE,
                'title' => 'Because Jesus Loves Me, God Made Me Special!',
                'subtitle' => 'Insegurança/comparação → Maravilhosamente Formado por Deus (Salmos 139:14 NIrV)',
                'bible_reference' => 'Psalm 139:14 (NIrV)',
                'interior_type' => 'standard_color',
                'print_cost_usd' => 4.00,
                'status' => 'draft',
            ],
            [
                'code' => 'L06',
                'series' => BsBook::SERIES_KINDNESS_CHARACTER,
                'title' => 'Because Jesus Loves Me, I Love to Share!',
                'subtitle' => 'Egoísmo → Os Cinco Pães e Dois Peixinhos (João 6:9 NIrV)',
                'bible_reference' => 'John 6:9 (NIrV)',
                'interior_type' => 'standard_color',
                'print_cost_usd' => 4.00,
                'status' => 'draft',
            ],
            [
                'code' => 'L07',
                'series' => BsBook::SERIES_KINDNESS_CHARACTER,
                'title' => 'Because Jesus Loves Me, I Choose Kindness!',
                'subtitle' => 'Falta de empatia → Sejam Bondosos e Compassivos (Efésios 4:32 NIrV)',
                'bible_reference' => 'Ephesians 4:32 (NIrV)',
                'interior_type' => 'standard_color',
                'print_cost_usd' => 4.00,
                'status' => 'draft',
            ],
            [
                'code' => 'L08',
                'series' => BsBook::SERIES_KINDNESS_CHARACTER,
                'title' => 'Because Jesus Loves Me, I Always Tell the Truth!',
                'subtitle' => 'Mentira → Lábios Verdadeiros Agradam ao Senhor (Provérbios 12:22 NIrV)',
                'bible_reference' => 'Proverbs 12:22 (NIrV)',
                'interior_type' => 'standard_color',
                'print_cost_usd' => 4.00,
                'status' => 'draft',
            ],
            [
                'code' => 'L09',
                'series' => BsBook::SERIES_KINDNESS_CHARACTER,
                'title' => 'Because Jesus Loves Me, I Love & Forgive!',
                'subtitle' => 'Mágoa/raiva → Amar Porque Ele Nos Amou Primeiro (1 João 4:19 NIrV)',
                'bible_reference' => '1 John 4:19 (NIrV)',
                'interior_type' => 'standard_color',
                'print_cost_usd' => 4.00,
                'status' => 'draft',
            ],
            [
                'code' => 'L10',
                'series' => BsBook::SERIES_KINDNESS_CHARACTER,
                'title' => 'Because Jesus Loves Me, I Listen & Obey!',
                'subtitle' => 'Desobediência → Jesus Obediente em Nazaré (Lucas 2:51 NIrV)',
                'bible_reference' => 'Luke 2:51 (NIrV)',
                'interior_type' => 'standard_color',
                'print_cost_usd' => 4.00,
                'status' => 'draft',
            ],
            [
                'code' => 'C01',
                'series' => BsBook::SERIES_COLORING_BONUS,
                'title' => 'Peace & Courage Coloring Book (Series 1)',
                'subtitle' => 'Bônus para Colorir — Série 1: Coração e Paz (32 páginas P&B)',
                'bible_reference' => 'Mark 4 - Psalm 139 (NIrV)',
                'interior_type' => 'standard_bw',
                'print_cost_usd' => 2.15,
                'status' => 'draft',
            ],
            [
                'code' => 'C02',
                'series' => BsBook::SERIES_COLORING_BONUS,
                'title' => 'Kindness & Sharing Coloring Book (Series 2)',
                'subtitle' => 'Bônus para Colorir — Série 2: Bondade e Caráter (32 páginas P&B)',
                'bible_reference' => 'John 6 - Luke 2 (NIrV)',
                'interior_type' => 'standard_bw',
                'print_cost_usd' => 2.15,
                'status' => 'draft',
            ],
        ];

        $l01 = null;

        foreach ($books as $bookData) {
            $existing = BsBook::where('code', $bookData['code'])->first();
            $status = ($existing !== null && $existing->status !== 'draft')
                ? $existing->status
                : $bookData['status'];

            $book = BsBook::updateOrCreate(
                ['code' => $bookData['code']],
                [
                    'series' => $bookData['series'],
                    'title' => $bookData['title'],
                    'subtitle' => $bookData['subtitle'],
                    'bible_reference' => $bookData['bible_reference'],
                    'interior_type' => $bookData['interior_type'],
                    'trim_size' => '8.5x8.5',
                    'bleed_size' => '8.75x8.75',
                    'total_pages' => 32,
                    'print_cost_usd' => $bookData['print_cost_usd'],
                    'status' => $status,
                ]
            );

            if ($book->code === 'L01') {
                $l01 = $book;
            }
        }

        if ($l01 !== null) {
            foreach ($this->l01Pages() as $pageData) {
                BsBookPage::updateOrCreate(
                    [
                        'book_id' => $l01->id,
                        'page_number' => $pageData['page_number'],
                    ],
                    [
                        'section_type' => $pageData['section_type'],
                        'page_title' => $pageData['page_title'],
                        'page_text' => $pageData['page_text'],
                        'illustration_prompt' => $pageData['illustration_prompt'],
                        'show_page_number' => $pageData['show_page_number'],
                    ]
                );
            }
        }
    }

    /**
     * Exact 32-page definition for Book L01.
     *
     * @return array<int, array<string, mixed>>
     */
    private function l01Pages(): array
    {
        return [
            [
                'page_number' => 1,
                'section_type' => 'front_matter',
                'show_page_number' => false,
                'page_title' => 'Page 1 — Folha de Rosto (Title Page)',
                'page_text' => implode("\n", [
                    'Because Jesus Loves Me, I Can Be Brave!',
                    'Book 1 of the "Because Jesus Loves Me..." Series',
                    'Based on Mark 4:35–41 (NIrV)',
                    'The Light of the World Kids',
                ]),
                'illustration_prompt' => 'Warm 2D storybook title page illustration, square 1:1 format, soft cream paper background (#FFFDF6), gentle golden glowing clay oil lamp at the bottom center surrounded by soft olive branches and twinkling gold stars, generous clean empty space in the upper two-thirds for book title typography, charming friendly children\'s book art style, clean dark brown outlines --ar 1:1',
            ],
            [
                'page_number' => 2,
                'section_type' => 'front_matter',
                'show_page_number' => false,
                'page_title' => 'Page 2 — Página de Pertença (This Book Belongs To)',
                'page_text' => implode("\n", [
                    'This Book Belongs To: ____________________________________',
                    'Date: ____________________',
                ]),
                'illustration_prompt' => 'Charming 2D children\'s storybook bookplate page, square 1:1 format, soft cream background with delicate pastel blue sky clouds at the top corners and gentle green Judean hills with a cute little white lamb and golden stars at the bottom corners, wide clean blank center area for a child to write their name, warm storybook art style --ar 1:1',
            ],
            [
                'page_number' => 3,
                'section_type' => 'front_matter',
                'show_page_number' => false,
                'page_title' => 'Page 3 — Copyright & Créditos NIrV',
                'page_text' => implode("\n", [
                    '© 2026 The Light of the World Kids. All rights reserved.',
                    'Scripture quotations taken from the Holy Bible, New International Reader’s Version® (NIrV®). Copyright © 1995, 1996, 1998, 2014 by Biblica, Inc.® Used by permission.',
                    'Printed via Lulu Direct • lightoftheworldkids.com',
                ]),
                'illustration_prompt' => 'Minimalist 2D storybook background page, square 1:1 format, warm off-white textured paper, small golden star and tiny olive sprig accent at the bottom center, clean empty layout for copyright text, soft pastel palette --ar 1:1',
            ],
            [
                'page_number' => 4,
                'section_type' => 'front_matter',
                'show_page_number' => false,
                'page_title' => 'Page 4 — Dedicatória (Dedication)',
                'page_text' => 'For every little heart who ever felt afraid in the dark—may you always remember that Jesus loves you, holds your hand, and is stronger than any storm. In Jesus\' name, Amen.',
                'illustration_prompt' => 'Sweet 2D children\'s book dedication page illustration, square 1:1 format, soft cream background, a small glowing golden lantern and two twinkling stars centered below a clean empty reading area, warm comforting colors, gentle storybook outlines --ar 1:1',
            ],
            [
                'page_number' => 5,
                'section_type' => 'front_matter',
                'show_page_number' => false,
                'page_title' => 'Page 5 — Bônus Grátis & QR Code (Free Family Bonus)',
                'page_text' => implode("\n", [
                    '★ FREE BONUS FOR YOUR FAMILY ★',
                    'Your 30-Day Prayer & Coloring Journal',
                    'Scan the QR code below or visit: lightoftheworldkids.com/brave-bonus',
                    '[ QR CODE PLACEHOLDER ]',
                ]),
                'illustration_prompt' => 'Clean 2D storybook bonus page design, square 1:1 format, soft cream background with light watercolor sky wash behind the header and grassy border at the bottom, clear white centered space for text and a square QR code, friendly golden stars --ar 1:1',
            ],
            [
                'page_number' => 6,
                'section_type' => 'front_matter',
                'show_page_number' => false,
                'page_title' => 'Page 6 — Carta aos Pais e Famílias (To Parents and Families)',
                'page_text' => 'To Parents and Families: This book bridges your child’s everyday feelings with the true story of Jesus calming the storm in Mark 4:35–41. Remind your child: being brave means trusting Jesus because He loves us! With love, The Light of the World Kids',
                'illustration_prompt' => 'Warm 2D storybook letter page background, square 1:1 format, soft cream paper texture with subtle golden light rays from the top corner and gentle olive bushes along the bottom edge, wide clean space for parent letter text --ar 1:1',
            ],
            [
                'page_number' => 7,
                'section_type' => 'story_illustration',
                'show_page_number' => true,
                'page_title' => 'Page 7 — Cena Ilustrada: A Tempestade Lá Fora (Sem Texto)',
                'page_text' => '[ NO STORY TEXT — FULL-BLEED 1:1 SCENE ILLUSTRATION ]',
                'illustration_prompt' => 'Cozy 2D children\'s storybook full-bleed illustration with NO STORY TEXT, square 1:1 format, a cute 5-year-old boy (Eli) sitting up in his bed at night holding his soft plaid blanket up to his chin with wide worried eyes, rain drops on the bedroom window showing a stormy dark blue sky and bright lightning outside, warm soft smiling star nightlight glowing on the wooden nightstand, charming 2D animation art style, clean dark brown outlines --ar 1:1',
            ],
            [
                'page_number' => 8,
                'section_type' => 'story_text',
                'show_page_number' => true,
                'page_title' => 'Page 8 — Página de Texto: O Medo da Tempestade (Com Vinhetas)',
                'page_text' => implode("\n", [
                    'Boom! Crash! Rain tapped loudly against Eli’s bedroom window, and bright lightning flashed across the night sky.',
                    '',
                    'Shadows danced across the wall. The dark room felt very big, and Eli felt very small and scared. "Mom!" he whispered softly, pulling his blanket up to his chin.',
                ]),
                'illustration_prompt' => '2D children\'s storybook text page layout matching the facing bedroom storm scene, square 1:1 format, soft cream textured paper background (#FFFDF6) with a gentle pastel midnight-blue watercolor wash in the center behind the centered text, small cute 2D corner vignettes of a little storm cloud with raindrops at the top and a tiny glowing star nightlight at the bottom, wide clean space for legible text --ar 1:1',
            ],
            [
                'page_number' => 9,
                'section_type' => 'story_illustration',
                'show_page_number' => true,
                'page_title' => 'Page 9 — Cena Ilustrada: Mamãe Abre a Bíblia (Sem Texto)',
                'page_text' => '[ NO STORY TEXT — FULL-BLEED 1:1 SCENE ILLUSTRATION ]',
                'illustration_prompt' => 'Warm 2D storybook full-bleed illustration with NO STORY TEXT, square 1:1 format, a loving mother sitting on the edge of her young son Eli\'s bed hugging him warmly with one arm while holding open an illustrated Bible with a soft golden light rising from the pages, cozy bedroom lighting with the glowing star nightlight, charming 2D storybook art style --ar 1:1',
            ],
            [
                'page_number' => 10,
                'section_type' => 'story_text',
                'show_page_number' => true,
                'page_title' => 'Page 10 — Página de Texto: Alguém Maior que a Tempestade (Com Vinhetas)',
                'page_text' => implode("\n", [
                    'Mom walked into the room and sat gently on the edge of Eli’s bed. She wrapped a warm arm around him and opened his picture storybook Bible.',
                    '',
                    '"When storms blow outside or inside our hearts, Eli, we can remember someone who is stronger than any storm," Mom said softly. "Jesus is always with you."',
                ]),
                'illustration_prompt' => '2D children\'s storybook text page layout matching the mother and open Bible scene, square 1:1 format, soft cream textured paper background (#FFFDF6) with a warm golden-cream watercolor wash in the center, delicate small 2D illustrations of an open glowing storybook Bible and twinkling golden stars along the bottom border, clean layout for centered text --ar 1:1',
            ],
            [
                'page_number' => 11,
                'section_type' => 'story_illustration',
                'show_page_number' => true,
                'page_title' => 'Page 11 — Cena Ilustrada: Jesus e os Discípulos no Barco (Sem Texto)',
                'page_text' => '[ NO STORY TEXT — FULL-BLEED 1:1 SCENE ILLUSTRATION ]',
                'illustration_prompt' => '2D biblical storybook full-bleed illustration with NO STORY TEXT matching The Light of the World style, square 1:1 format, Jesus in a cream tunic and warm sash with Peter and His disciples inside a traditional wooden fishing boat on the calm Sea of Galilee at sunset, golden and pastel pink sky with rolling Judean hills in the distance, joyful peaceful expressions --ar 1:1',
            ],
            [
                'page_number' => 12,
                'section_type' => 'story_text',
                'show_page_number' => true,
                'page_title' => 'Page 12 — Página de Texto: Navegando no Mar da Galileia (Com Vinhetas)',
                'page_text' => implode("\n", [
                    'Mom turned the page, and Eli closed his eyes to imagine. Long ago, Jesus and His disciples climbed into a wooden fishing boat on the Sea of Galilee.',
                    '',
                    'The evening sun was setting, painting the sky in warm gold and pink. Jesus looked at His friends with deep love as they sailed across the peaceful water.',
                ]),
                'illustration_prompt' => '2D biblical storybook text page layout matching the Sea of Galilee sunset scene, square 1:1 format, soft cream textured paper background (#FFFDF6) with a soft pastel pink and gold sunset wash in the center, tiny 2D illustrations of a small wooden fishing boat on gentle ripples and olive branches along the bottom, clean space for centered text --ar 1:1',
            ],
            [
                'page_number' => 13,
                'section_type' => 'story_illustration',
                'show_page_number' => true,
                'page_title' => 'Page 13 — Cena Ilustrada: A Tempestade Começa no Mar (Sem Texto)',
                'page_text' => '[ NO STORY TEXT — FULL-BLEED 1:1 SCENE ILLUSTRATION ]',
                'illustration_prompt' => '2D biblical storybook full-bleed illustration with NO STORY TEXT, square 1:1 format, the wooden fishing boat rocking on big swirling blue waves on the Sea of Galilee, dark stormy clouds rolling down from the hills overhead, disciples holding onto the ropes and wooden sides looking surprised as cold water splashes, kid-friendly 2D animation art style --ar 1:1',
            ],
            [
                'page_number' => 14,
                'section_type' => 'story_text',
                'show_page_number' => true,
                'page_title' => 'Page 14 — Página de Texto: Ventos Fortes e Ondas Altas (Com Vinhetas)',
                'page_text' => implode("\n", [
                    'Suddenly, dark clouds rolled down from the hills! A wild, howling wind began to blow across the sea.',
                    '',
                    'Tall waves rose up and crashed against the wooden boat! Splash! Whoosh! Cold water sprayed over the sides.',
                ]),
                'illustration_prompt' => '2D biblical storybook text page layout matching the stormy Galilee sea scene, square 1:1 format, soft cream textured paper background (#FFFDF6) with a soft stormy sky-blue watercolor wash in the center, small 2D illustrations of swirling wind gusts at the top corners and curling blue ocean waves at the bottom, clean space for centered text --ar 1:1',
            ],
            [
                'page_number' => 15,
                'section_type' => 'story_illustration',
                'show_page_number' => true,
                'page_title' => 'Page 15 — Cena Ilustrada: Os Discípulos com Medo e Jesus Dormindo (Sem Texto)',
                'page_text' => '[ NO STORY TEXT — FULL-BLEED 1:1 SCENE ILLUSTRATION ]',
                'illustration_prompt' => '2D biblical storybook full-bleed illustration with NO STORY TEXT, square 1:1 format, split focus inside the wooden boat on wavy waters: anxious Peter and disciples bailing water while Jesus sleeps peacefully resting His head on a soft cushion at the stern of the boat surrounded by a subtle warm golden aura, charming 2D storybook style --ar 1:1',
            ],
            [
                'page_number' => 16,
                'section_type' => 'story_text',
                'show_page_number' => true,
                'page_title' => 'Page 16 — Página de Texto: Jesus Descansava em Paz (Com Vinhetas)',
                'page_text' => implode("\n", [
                    'Peter and the disciples held on tightly. Their hearts beat fast, and they felt very afraid. "Our boat is filling with water!" they cried out.',
                    '',
                    'Look at the back of the boat—where was Jesus? Jesus was resting peacefully on a cushion, completely calm and unafraid!',
                ]),
                'illustration_prompt' => '2D biblical storybook text page layout matching the boat scene, square 1:1 format, soft cream textured paper background (#FFFDF6) with a soft warm golden watercolor glow in the center, tiny 2D illustrations of a soft woven boat cushion, a glowing clay lantern, and gentle waves along the bottom border, clean layout for centered text --ar 1:1',
            ],
            [
                'page_number' => 17,
                'section_type' => 'story_illustration',
                'show_page_number' => true,
                'page_title' => 'Page 17 — Cena Ilustrada: Acordando Jesus no Barco (Sem Texto)',
                'page_text' => '[ NO STORY TEXT — FULL-BLEED 1:1 SCENE ILLUSTRATION ]',
                'illustration_prompt' => '2D biblical storybook full-bleed illustration with NO STORY TEXT, square 1:1 format, Jesus standing calm, steady, and full of gentle authority in the middle of the wooden fishing boat while Peter and the disciples look up at Him hopefully, stormy blue sea around them, warm 2D character design with clean dark outlines --ar 1:1',
            ],
            [
                'page_number' => 18,
                'section_type' => 'story_text',
                'show_page_number' => true,
                'page_title' => 'Page 18 — Página de Texto: Jesus se Levanta no Barco (Com Vinhetas)',
                'page_text' => implode("\n", [
                    'The disciples hurried to wake Jesus up. "Teacher! Don\'t you care if we drown?" they asked.',
                    '',
                    'Jesus opened His kind, loving eyes. He stood up steady and tall right in the middle of the rocking boat.',
                ]),
                'illustration_prompt' => '2D biblical storybook text page layout matching Jesus standing in the boat, square 1:1 format, soft cream textured paper background (#FFFDF6) with a soft sky-blue and gold watercolor wash in the center, small 2D illustrations of coiled boat rope, a wooden oar, and gentle water splashes at the bottom corners, clean layout for centered text --ar 1:1',
            ],
            [
                'page_number' => 19,
                'section_type' => 'story_illustration',
                'show_page_number' => true,
                'page_title' => 'Page 19 — Cena Ilustrada: Jesus Ordena "Quiet! Be Still!" (Sem Texto)',
                'page_text' => '[ NO STORY TEXT — FULL-BLEED 1:1 SCENE ILLUSTRATION ]',
                'illustration_prompt' => 'Dramatic yet gentle 2D biblical storybook full-bleed illustration with NO STORY TEXT, square 1:1 format, Jesus standing in the boat with one hand raised peacefully toward the stormy sea, warm golden light radiating outward from Jesus pushing back the dark storm clouds, waves beginning to flatten, inspiring 2D animation art style --ar 1:1',
            ],
            [
                'page_number' => 20,
                'section_type' => 'story_text',
                'show_page_number' => true,
                'page_title' => 'Page 20 — Página de Texto: Três Palavras de Poder (Com Vinhetas)',
                'page_text' => implode("\n", [
                    'Jesus looked out at the roaring wind and the crashing waves. He raised His hand with gentle power and spoke three strong words:',
                    '',
                    '"Quiet! Be still!" (Mark 4:39 NIrV)',
                ]),
                'illustration_prompt' => '2D biblical storybook text page layout matching Jesus calming the storm, square 1:1 format, soft cream textured paper background (#FFFDF6) with warm radiant golden sunbeams framing a soft pastel wash in the center, tiny 2D illustrations of parting clouds and calming golden-blue ripples along the bottom, clean layout for centered text --ar 1:1',
            ],
            [
                'page_number' => 21,
                'section_type' => 'story_illustration',
                'show_page_number' => true,
                'page_title' => 'Page 21 — Cena Ilustrada: O Mar Completamente Calmo (Sem Texto)',
                'page_text' => '[ NO STORY TEXT — FULL-BLEED 1:1 SCENE ILLUSTRATION ]',
                'illustration_prompt' => 'Peaceful 2D biblical storybook full-bleed illustration with NO STORY TEXT, square 1:1 format, the Sea of Galilee completely calm and glassy reflecting twinkling golden stars in a deep serene night sky, the wooden boat floating gently, disciples smiling in amazement and relief --ar 1:1',
            ],
            [
                'page_number' => 22,
                'section_type' => 'story_text',
                'show_page_number' => true,
                'page_title' => 'Page 22 — Página de Texto: Estrelas Brilhando no Mar Quieto (Com Vinhetas)',
                'page_text' => implode("\n", [
                    'Right away, the roaring wind stopped! The wild waves became completely smooth and still, like a shiny blue mirror.',
                    '',
                    'The dark clouds vanished, and bright golden stars began to twinkle softly over the quiet Sea of Galilee.',
                ]),
                'illustration_prompt' => '2D biblical storybook text page layout matching the starry calm sea scene, square 1:1 format, soft cream textured paper background (#FFFDF6) with a serene pastel blue and starlight wash in the center, small 2D illustrations of twinkling gold stars at the top and smooth glassy blue water with a tiny dove at the bottom, clean layout for centered text --ar 1:1',
            ],
            [
                'page_number' => 23,
                'section_type' => 'story_illustration',
                'show_page_number' => true,
                'page_title' => 'Page 23 — Cena Ilustrada: Jesus Conversa com os Discípulos (Sem Texto)',
                'page_text' => '[ NO STORY TEXT — FULL-BLEED 1:1 SCENE ILLUSTRATION ]',
                'illustration_prompt' => 'Warm 2D biblical storybook full-bleed illustration with NO STORY TEXT, square 1:1 format, Jesus sitting closely with Peter and the disciples inside the calm wooden boat under the starry Galilee sky, warm golden clay lantern glowing on the boat deck, expressions of deep peace, joy, and trust --ar 1:1',
            ],
            [
                'page_number' => 24,
                'section_type' => 'story_text',
                'show_page_number' => true,
                'page_title' => 'Page 24 — Página de Texto: Até o Vento e o Mar Obedecem a Jesus (Com Vinhetas)',
                'page_text' => implode("\n", [
                    'Jesus sat beside His friends and asked gently, "Why are you so afraid? Do you still have no faith?"',
                    '',
                    'Peter smiled and took a deep, calm breath. Even the wind and the waves obeyed Jesus—and Jesus loved them very much!',
                ]),
                'illustration_prompt' => '2D biblical storybook text page layout matching the peaceful boat conversation, square 1:1 format, soft cream textured paper background (#FFFDF6) with a warm golden lantern-light wash in the center, small 2D illustrations of a glowing clay oil lamp and olive branches at the bottom center, clean layout for centered text --ar 1:1',
            ],
            [
                'page_number' => 25,
                'section_type' => 'story_illustration',
                'show_page_number' => true,
                'page_title' => 'Page 25 — Cena Ilustrada: Eli Sorrindo Corajoso no Quarto (Sem Texto)',
                'page_text' => '[ NO STORY TEXT — FULL-BLEED 1:1 SCENE ILLUSTRATION ]',
                'illustration_prompt' => 'Warm 2D children\'s storybook full-bleed illustration with NO STORY TEXT, square 1:1 format, Eli sitting happily in his cozy bed with a brave, peaceful smile looking out the bedroom window where soft moonlight and stars shine gently, his mother smiling warmly beside him, soft pastel night colors --ar 1:1',
            ],
            [
                'page_number' => 26,
                'section_type' => 'story_text',
                'show_page_number' => true,
                'page_title' => 'Page 26 — Página de Texto: Jesus Cuida de Mim Também! (Com Vinhetas)',
                'page_text' => implode("\n", [
                    'Eli opened his eyes and took a slow, deep breath. He looked out his bedroom window. The wind didn\'t sound loud anymore, and the shadows didn\'t feel scary at all.',
                    '',
                    '"Because Jesus calmed the storm, He can take care of me too!" Eli said with a happy, brave smile.',
                ]),
                'illustration_prompt' => '2D children\'s storybook text page layout matching Eli\'s brave smile in bed, square 1:1 format, soft cream textured paper background (#FFFDF6) with a soft moonlight-blue and gold wash in the center, small 2D illustrations of a smiling crescent moon, golden stars, and a cozy star nightlight at the bottom, clean layout for centered text --ar 1:1',
            ],
            [
                'page_number' => 27,
                'section_type' => 'story_illustration',
                'show_page_number' => true,
                'page_title' => 'Page 27 — Cena Ilustrada: Eli Dormindo Seguro e em Paz (Sem Texto)',
                'page_text' => '[ NO STORY TEXT — FULL-BLEED 1:1 SCENE ILLUSTRATION ]',
                'illustration_prompt' => 'Serene 2D bedtime storybook full-bleed illustration with NO STORY TEXT, square 1:1 format, young Eli sleeping peacefully tucked under his cozy plaid blanket with a gentle smile, a warm golden star nightlight glowing softly on the bedside table and stars twinkling outside the window --ar 1:1',
            ],
            [
                'page_number' => 28,
                'section_type' => 'story_text',
                'show_page_number' => true,
                'page_title' => 'Page 28 — Página de Texto: Boa Noite, Coração Corajoso (Com Vinhetas)',
                'page_text' => implode("\n", [
                    'Mom kissed Eli’s forehead and tucked his soft blanket around his shoulders.',
                    '',
                    'Eli closed his eyes and drifted off to sleep, safe and brave—because Jesus loves him!',
                ]),
                'illustration_prompt' => '2D bedtime storybook text page layout matching Eli sleeping peacefully, square 1:1 format, soft cream textured paper background (#FFFDF6) with a gentle warm pastel wash in the center, small 2D illustrations of a cute sleeping little white lamb and twinkling golden stars along the bottom border, clean layout for centered text --ar 1:1',
            ],
            [
                'page_number' => 29,
                'section_type' => 'back_matter',
                'show_page_number' => true,
                'page_title' => 'Page 29 — Versículo para Guardar no Coração (Scripture to Remember)',
                'page_text' => '"He got up and ordered the wind to stop. He said to the waves, \'Quiet! Be still!\' Then the wind died down. And it became completely calm." — Mark 4:39 (NIrV)',
                'illustration_prompt' => '2D storybook verse card illustration, square 1:1 format, soft cream background with a gentle calm blue wave border at the bottom, golden stars and a small glowing clay lamp framing a clean central space for the Bible verse --ar 1:1',
            ],
            [
                'page_number' => 30,
                'section_type' => 'back_matter',
                'show_page_number' => true,
                'page_title' => 'Page 30 — Para Conversar em Família (Talk Together)',
                'page_text' => implode("\n", [
                    '1. What made Eli feel scared at the beginning of the story?',
                    '2. What three words did Jesus say to the storm on the Sea of Galilee?',
                    '3. Next time you feel scared of the dark or something new, how can remembering Jesus help you feel brave?',
                ]),
                'illustration_prompt' => '2D storybook discussion page design, square 1:1 format, soft pastel blue watercolor wash in the center over cream paper, small cute illustration of a glowing clay oil lamp and olive leaves at the bottom corner, generous clean space for 3 family questions --ar 1:1',
            ],
            [
                'page_number' => 31,
                'section_type' => 'back_matter',
                'show_page_number' => true,
                'page_title' => 'Page 31 — Oração da Noite (Bedtime Prayer)',
                'page_text' => 'Dear Jesus, Thank You for loving me so much. When I feel scared of the dark, loud noises, or big storms, help me remember that You are always right beside me and stronger than any fear. Fill my heart with Your peace tonight. Amen.',
                'illustration_prompt' => 'Gentle 2D bedtime prayer page illustration, square 1:1 format, starry night sky gradient at the top fading into soft cream paper, a cute sleeping white lamb on a woven mat beside a glowing clay lantern at the bottom right, clean centered area for prayer text --ar 1:1',
            ],
            [
                'page_number' => 32,
                'section_type' => 'back_matter',
                'show_page_number' => true,
                'page_title' => 'Page 32 — Catálogo da Série (More Books in This Series)',
                'page_text' => 'More Books in the "Because Jesus Loves Me..." Series (Books 1–5) + YouTube: @TheLightOfTheWorldGospel + Free Printables: lightoftheworldkids.com',
                'illustration_prompt' => 'Cheerful 2D children\'s book back-matter page, square 1:1 format, soft cream background with colorful mini storybook icons, golden stars, and the glowing clay oil lamp emblem at the bottom center, clean layout for series catalog list --ar 1:1',
            ],
        ];
    }
}
