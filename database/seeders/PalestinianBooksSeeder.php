<?php

namespace Database\Seeders;

use App\Models\Books;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PalestinianBooksSeeder extends Seeder
{
    public function run(): void
    {
        $books = [
            [
                'title' => "The Hundred Years' War on Palestine",
                'author' => 'Rashid Khalidi',
                'isbn' => '9781627798556',
                'cover' => '/covers/9334801.jpg',
            ],
            [
                'title' => 'The Ethnic Cleansing of Palestine',
                'author' => 'Ilan Pappé',
                'isbn' => '9781851685554',
                'cover' => '/covers/2043961.jpg',
            ],
            [
                'title' => 'Palestine: A Four Thousand Year History',
                'author' => 'Nur Masalha',
                'isbn' => '9781786992727',
                'cover' => null,
            ],
            [
                'title' => 'The Question of Palestine',
                'author' => 'Edward W. Said',
                'isbn' => '9780679739882',
                'cover' => '/covers/420412.jpg',
            ],
            [
                'title' => 'Palestinian Identity',
                'author' => 'Rashid Khalidi',
                'isbn' => '9780231105156',
                'cover' => '/covers/144297.jpg',
            ],
            [
                'title' => 'The Iron Cage',
                'author' => 'Rashid Khalidi',
                'isbn' => '9780807003091',
                'cover' => '/covers/1526036.jpg',
            ],
            [
                'title' => 'Justice for Some',
                'author' => 'Noura Erakat',
                'isbn' => '9780804798259',
                'cover' => '/covers/8806025.jpg',
            ],
            [
                'title' => 'On Palestine',
                'author' => 'Noam Chomsky & Ilan Pappé',
                'isbn' => '9781608464708',
                'cover' => '/covers/9152496.jpg',
            ],
            [
                'title' => 'Gaza: An Inquest into Its Martyrdom',
                'author' => 'Norman G. Finkelstein',
                'isbn' => '9780520295711',
                'cover' => null,
            ],
            [
                'title' => 'The Palestine Laboratory',
                'author' => 'Antony Loewenstein',
                'isbn' => '9781839762086',
                'cover' => '/covers/15102923.jpg',
            ],
            [
                'title' => 'A Day in the Life of Abed Salama',
                'author' => 'Nathan Thrall',
                'isbn' => '9781250851531',
                'cover' => '/covers/15237530.jpg',
            ],
            [
                'title' => 'The Only Language They Understand',
                'author' => 'Nathan Thrall',
                'isbn' => '9781627797092',
                'cover' => '/covers/14503240.jpg',
            ],
            [
                'title' => 'Armed Struggle and the Search for State',
                'author' => 'Yezid Sayigh',
                'isbn' => '9780198296430',
                'cover' => '/covers/1134408.jpg',
            ],
            [
                'title' => 'The Birth of the Palestinian Refugee Problem Revisited',
                'author' => 'Benny Morris',
                'isbn' => '9780521009676',
                'cover' => '/covers/328605.jpg',
            ],
            [
                'title' => 'Palestine',
                'author' => 'Joe Sacco',
                'isbn' => '9781560974321',
                'cover' => '/covers/15198470.jpg',
            ],
            [
                'title' => 'Footnotes in Gaza',
                'author' => 'Joe Sacco',
                'isbn' => '9780805073478',
                'cover' => '/covers/9523868.jpg',
            ],
            [
                'title' => 'Gaza Writes Back',
                'author' => 'Refaat Alareer (editor)',
                'isbn' => '9781935982357',
                'cover' => '/covers/7870531.jpg',
            ],
            [
                'title' => 'Things You May Find Hidden in My Ear',
                'author' => 'Mosab Abu Toha',
                'isbn' => '9780872868601',
                'cover' => '/covers/12014816.jpg',
            ],
            [
                'title' => 'Forest of Noise',
                'author' => 'Mosab Abu Toha',
                'isbn' => '9780593803974',
                'cover' => '/covers/14835254.jpg',
            ],
            [
                'title' => 'Rifqa',
                'author' => 'Mohammed El-Kurd',
                'isbn' => '9781642595864',
                'cover' => '/covers/14586261.jpg',
            ],
            [
                'title' => 'If I Must Die: Poetry and Prose',
                'author' => 'Refaat Alareer',
                'isbn' => '9781682196625',
                'cover' => '/covers/14828539.jpg',
            ],
            [
                'title' => 'The Message',
                'author' => 'Ta-Nehisi Coates',
                'isbn' => '9780593230381',
                'cover' => '/covers/14750902.jpg',
            ],
            [
                'title' => 'Men in the Sun',
                'author' => 'Ghassan Kanafani',
                'isbn' => '9780894108573',
                'cover' => '/covers/5387071.jpg',
            ],
            [
                'title' => "Palestine's Children",
                'author' => 'Ghassan Kanafani',
                'isbn' => '9780894108900',
                'cover' => '/covers/12349020.jpg',
            ],
            [
                'title' => "All That's Left to You",
                'author' => 'Ghassan Kanafani',
                'isbn' => '9780894105480',
                'cover' => '/covers/807201.jpg',
            ],
            [
                'title' => 'The Secret Life of Saeed',
                'author' => 'Emile Habiby',
                'isbn' => '9781566564151',
                'cover' => '/covers/807124.jpg',
            ],
            [
                'title' => 'Wild Thorns',
                'author' => 'Sahar Khalifeh',
                'isbn' => '9781566563369',
                'cover' => '/covers/807068.jpg',
            ],
            [
                'title' => 'Minor Detail',
                'author' => 'Adania Shibli',
                'isbn' => '9781913097172',
                'cover' => '/covers/10836450.jpg',
            ],
            [
                'title' => 'Gate of the Sun',
                'author' => 'Elias Khoury',
                'isbn' => '9780312426705',
                'cover' => '/covers/182050.jpg',
            ],
            [
                'title' => 'I Saw Ramallah',
                'author' => 'Mourid Barghouti',
                'isbn' => '9781400032662',
                'cover' => '/covers/744919.jpg',
            ],
            [
                'title' => 'The Revolution of 1936–1939 in Palestine',
                'author' => 'Ghassan Kanafani',
                'isbn' => '9781736850046',
                'cover' => '/covers/15091506.jpg',
            ],
            [
                'title' => 'أم سعد',
                'author' => 'غسان كنفاني',
                'isbn' => null,
                'cover' => null,
            ],
            [
                'title' => 'أرض البرتقال الحزين',
                'author' => 'غسان كنفاني',
                'isbn' => null,
                'cover' => null,
            ],
            [
                'title' => 'الوقائع الغريبة في اختفاء سعيد أبي النحس المتشائل',
                'author' => 'إميل حبيبي',
                'isbn' => '9789770705902',
                'cover' => null,
            ],
            [
                'title' => 'أولاد الغيتو: اسمي آدم',
                'author' => 'إلياس خوري',
                'isbn' => '9789953895093',
                'cover' => '/covers/12539047.jpg',
            ],
            [
                'title' => 'لا أريد لهذه القصيدة أن تنتهي',
                'author' => 'محمود درويش',
                'isbn' => '9789953214146',
                'cover' => '/covers/10881656.jpg',
            ],
            [
                'title' => 'ذاكرة للنسيان',
                'author' => 'محمود درويش',
                'isbn' => '9789953212609',
                'cover' => '/covers/11962341.jpg',
            ],
            [
                'title' => 'منتصف الليل',
                'author' => 'مريد البرغوثي',
                'isbn' => '9789953211886',
                'cover' => null,
            ],
            [
                'title' => 'تفصيل ثانوي',
                'author' => 'أدنية شبلي',
                'isbn' => '9789953895307',
                'cover' => '/covers/10097948.jpg',
            ],
            [
                'title' => 'سفر الاختفاء',
                'author' => 'ابتسام عازم',
                'isbn' => '9789933350373',
                'cover' => '/covers/8757192.jpg',
            ],
        ];

        DB::transaction(function () use ($books) {
            foreach ($books as $book) {
                Books::updateOrCreate(
                    [
                        'titre' => $book['title'],
                        'auteur' => $book['author'],
                    ],
                    [
                        'ISBN' => $book['isbn'],
                        'image_path' => $book['cover'],
                    ]
                );
            }
        });

        $this->command->info('Imported '.count($books).' Palestinian books.');
    }
}
