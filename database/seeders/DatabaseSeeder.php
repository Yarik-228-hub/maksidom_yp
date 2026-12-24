<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('users')->where('login','masterdom')->exists()) {
            $this->command?->info('Демонстрационные данные уже загружены.');
            return;
        }

        DB::transaction(function () {
            $now = now();
            $adminId = $this->user('Администратор','masterdom','79000000000','admin@masterdom.local','masterdom','admin');
            $customerId = $this->user('Анна Смирнова','anna','79001112233','anna@example.com','123456','customer');

            $tree = [
                'Ремонт и отделка' => ['Квартиры, комнаты, офисы', [
                    'Ремонт квартир' => ['Косметический ремонт','Капитальный ремонт'],
                    'Отделка' => ['Шпаклёвка стен','Покраска стен'],
                    'Плиточные работы' => ['Укладка плитки'],
                    'Дизайн интерьера' => ['Дизайн-проект'],
                ]],
                'Электромонтаж' => ['Проводка, розетки, освещение', [
                    'Электрика' => ['Замена проводки','Установка розеток и щитов'],
                    'Монтаж освещения' => ['Монтаж освещения'],
                ]],
                'Сантехнические работы' => ['Монтаж и ремонт коммуникаций', [
                    'Установка сантехники' => ['Установка душевой кабины'],
                ]],
                'Мебель и установка' => ['Сборка, монтаж, изготовление', [
                    'Сборка мебели' => ['Сборка мебели'],
                ]],
            ];

            $catIds = $subIds = $serviceIds = [];
            foreach ($tree as $catName => [$catDescription, $subtree]) {
                $catId = DB::table('categories')->insertGetId([
                    'name'=>$catName,'description'=>$catDescription,'is_active'=>true,
                ]);
                $catIds[$catName] = $catId;
                foreach ($subtree as $subName => $serviceNames) {
                    $subId = DB::table('subcategories')->insertGetId([
                        'category_id'=>$catId,'name'=>$subName,'is_active'=>true,
                    ]);
                    $subIds[$subName] = $subId;
                    foreach ($serviceNames as $serviceName) {
                        $serviceIds[$serviceName] = DB::table('services')->insertGetId([
                            'subcategory_id'=>$subId,'name'=>$serviceName,
                            'description'=>'Вид услуги: '.mb_strtolower($serviceName),'is_active'=>true,
                        ]);
                    }
                }
            }

            $executors = [
                ['Александр Ковалёв','kovalev','79001000001','kovalev@example.com','Нижний Новгород','Ремонт и отделка','approved',
                    'Комплексный ремонт квартир и отдельных помещений. Работаю по договору, предоставляю гарантию на выполненные работы.',
                    ['Косметический ремонт'=>[1500,'м²'],'Укладка плитки'=>[1200,'м²'],'Шпаклёвка стен'=>[450,'м²']],
                    [5,5,5,5,5,5,5,5,4]],
                ['Мария Соколова','sokolova','79001000002','sokolova@example.com','Нижний Новгород','Ремонт и отделка','approved',
                    'Дизайн интерьера, подбор материалов и авторское сопровождение ремонта. Помогаю создать функциональное пространство.',
                    ['Дизайн-проект'=>[2000,'услуга']],
                    [5,5,5,5]],
                ['Иван Петров','petrov','79001000003','petrov@example.com','Дзержинск','Электромонтаж','approved',
                    'Электромонтажные работы любой сложности. Замена проводки, установка щитов, розеток и освещения.',
                    ['Замена проводки'=>[900,'пог. м'],'Установка розеток и щитов'=>[1500,'шт.']],
                    [5,5,5,5,4]],
                ['Сергей Никитин','nikitin','79001000004','nikitin@example.com','Нижний Новгород','Ремонт и отделка','pending',
                    'Работаю бригадой из двух человек. Косметический ремонт квартир и офисов.',
                    ['Косметический ремонт'=>[1300,'м²']],
                    []],
            ];

            $reviewTexts = [
                'Работа выполнена аккуратно и в срок. Результатом довольны!',
                'Профессиональный подход, всегда на связи. Все этапы согласовывали заранее.',
                'Рекомендую! Смета не изменилась, материалы подобрали вместе.',
            ];

            foreach ($executors as $executor) {
                [$fio,$login,$phone,$email,$city,$categoryName,$status,$about,$services,$ratings] = $executor;
                $executorId = $this->user($fio,$login,$phone,$email,'123456','executor');
                DB::table('executor_profiles')->insert([
                    'user_id'=>$executorId,'city'=>$city,'main_category_id'=>$catIds[$categoryName],
                    'description'=>$about,'contacts'=>'Телефон: +'.$phone.', email: '.$email,
                    'moderation_status'=>$status,
                ]);
                foreach ($services as $serviceName=>$info) {
                    DB::table('executor_services')->insert([
                        'executor_id'=>$executorId,'service_id'=>$serviceIds[$serviceName],
                        'description'=>'Выполню качественно и в срок','min_price'=>$info[0],
                        'unit'=>$info[1],'is_deleted'=>false,'created_at'=>$now,
                    ]);
                }
                if ($status === 'approved') {
                    foreach (['Ремонт кухни · 2025','Ванная комната · 2025','Гостиная · 2024'] as $title) {
                        DB::table('portfolio')->insert(['executor_id'=>$executorId,'title'=>$title,'created_at'=>$now]);
                    }
                }
                DB::table('notifications')->insert([
                    'user_id'=>$executorId,'text'=>'Добро пожаловать в МастерДом! Заполните профиль и отправьте его на модерацию.',
                    'is_read'=>false,'created_at'=>$now,
                ]);

                foreach ($ratings as $i=>$rating) {
                    $date = now()->subDays(20 + $i * 7);
                    $requestId = DB::table('requests')->insertGetId([
                        'customer_id'=>$customerId,
                        'title'=>'Заказ №'.($i+1).' ('.$fio.')',
                        'category_id'=>$catIds[$categoryName],
                        'description'=>'Выполненная работа',
                        'city'=>$city,'address'=>'ул. Примерная, 1',
                        'date_start'=>$date->toDateString(),
                        'budget_min'=>10000,'budget_max'=>60000,'status'=>'completed',
                        'is_blocked'=>false,'created_at'=>$date,
                    ]);
                    DB::table('offers')->insert([
                        'request_id'=>$requestId,'executor_id'=>$executorId,'price'=>30000,'days'=>10,
                        'description'=>'Выполню все работы','status'=>'accepted','created_at'=>$date,
                    ]);
                    DB::table('reviews')->insert([
                        'request_id'=>$requestId,'customer_id'=>$customerId,'executor_id'=>$executorId,
                        'rating'=>$rating,'comment'=>$reviewTexts[$i % 3],'is_hidden'=>false,'created_at'=>$date,
                    ]);
                    DB::table('status_history')->insert([
                        'request_id'=>$requestId,'old_status'=>null,'new_status'=>'completed',
                        'changed_by'=>$customerId,'comment'=>'Тестовые данные','created_at'=>$date,
                    ]);
                }
            }

            $openRequests = [
                ['Косметический ремонт кухни','Ремонт и отделка','Ремонт квартир','Нужно обновить стены, уложить фартук и заменить напольное покрытие. Площадь 12 м².','Нижний Новгород',35000,50000,0],
                ['Установка душевой кабины','Сантехнические работы','Установка сантехники','Демонтаж старой ванны, установка кабины и подключение коммуникаций.','Нижний Новгород',15000,25000,1],
                ['Разводка электрики в квартире','Электромонтаж','Электрика','Новостройка, 58 м². Требуется составить схему и выполнить монтаж.','Дзержинск',40000,60000,1],
            ];
            foreach ($openRequests as $item) {
                [$title,$categoryName,$subName,$description,$city,$min,$max,$days] = $item;
                $date = now()->subDays($days);
                $requestId = DB::table('requests')->insertGetId([
                    'customer_id'=>$customerId,'title'=>$title,'category_id'=>$catIds[$categoryName],
                    'subcategory_id'=>$subIds[$subName],'description'=>$description,'city'=>$city,
                    'address'=>'ул. Ленина, 10, кв. 5','date_start'=>now()->addDays(7)->toDateString(),
                    'budget_min'=>$min,'budget_max'=>$max,'status'=>'open','is_blocked'=>false,'created_at'=>$date,
                ]);
                DB::table('status_history')->insert([
                    'request_id'=>$requestId,'old_status'=>null,'new_status'=>'open',
                    'changed_by'=>$customerId,'comment'=>'Заявка создана','created_at'=>$date,
                ]);
            }

            DB::table('notifications')->insert([
                ['user_id'=>$customerId,'text'=>'Добро пожаловать в МастерДом!','is_read'=>false,'created_at'=>$now],
                ['user_id'=>$adminId,'text'=>'Исполнитель Сергей Никитин отправил профиль на модерацию.','is_read'=>false,'created_at'=>$now],
            ]);
        });

        $this->command?->info('Демо-данные МастерДом загружены.');
        $this->command?->info('Администратор: masterdom / masterdom');
        $this->command?->info('Заказчик: anna / 123456');
        $this->command?->info('Исполнители: kovalev, sokolova, petrov, nikitin / 123456');
    }

    private function user(string $fio, string $login, string $phone, string $email, string $password, string $role): int
    {
        return DB::table('users')->insertGetId([
            'fio'=>$fio,'login'=>$login,'phone'=>$phone,'email'=>$email,
            'password_hash'=>Hash::make($password),'role'=>$role,'is_blocked'=>false,
            'created_at'=>now(),'updated_at'=>now(),
        ]);
    }
}
