<?php

namespace Database\Seeders;

use App\Models\FAQ;
use App\Models\Page;
use App\Models\Plan;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class LandingPageTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

            $template = '{"payment_gateway_desc":"","payment_gateway_img":"[]","sec_two_first_title":"MOST ADVANCED SMS MARKETING TOOL","section_two_description":"With Text marketing tool, you can easily send targeted, personalized messages to your customers. Whether you are promoting a sale, announcing new products, or sending a discount code, SMS marketing is a powerful way to increase engagement and drive sales.","section_two_bg_image_file":"1700033223543.svg","section_two_feature_items":"[{\"sec_two_feature_title\":\"Easy To Use\",\"sec_two_feature_des\":\"With the user-friendly interface, you can quickly create and send SMS campaigns in just a few clicks.\",\"sec_two_feature_icon\":\"1700033124feature_icon0.gif\"},{\"sec_two_feature_title\":\"Targeted Messaging\",\"sec_two_feature_des\":\"Our tool allows you to segment your audience and send targeted messages based on their preferences and behavior\",\"sec_two_feature_icon\":\"1700033124feature_icon1.gif\"},{\"sec_two_feature_title\":\"Personalization\",\"sec_two_feature_des\":\"Customize your messages with your customers\\u2019 names or other personal information to make them feel valued and increase the chances of a sale\",\"sec_two_feature_icon\":\"1700033124feature_icon2.gif\"},{\"sec_two_feature_title\":\"Analytics\",\"sec_two_feature_des\":\"Our tool provides detailed analytics on your SMS campaigns, so you can track your ROI and optimize your future campaigns.\",\"sec_two_feature_icon\":\"1700033124feature_icon3.gif\"}]","section_three_title":"KEY FEATURES OF TEXT","section_three_feature_items":"[{\"sec_three_feature_title\":\"Two Way SMS\",\"sec_three_feature_icon\":\"1700033411sec_thr_f_i0.gif\"},{\"sec_three_feature_title\":\"Customer Management\",\"sec_three_feature_icon\":\"1700033411sec_thr_f_i1.gif\"},{\"sec_three_feature_title\":\"Reseller Management\",\"sec_three_feature_icon\":\"1700033411sec_thr_f_i2.gif\"},{\"sec_three_feature_title\":\"Dynamic SMS Gateway\",\"sec_three_feature_icon\":\"1700033411sec_thr_f_i3.gif\"},{\"sec_three_feature_title\":\"Payment Gateway\",\"sec_three_feature_icon\":\"1700033411sec_thr_f_i4.gif\"},{\"sec_three_feature_title\":\"SenderID Management\",\"sec_three_feature_icon\":\"1700033411sec_thr_f_i5.gif\"},{\"sec_three_feature_title\":\"SMS, MMS, WA, VOICE\",\"sec_three_feature_icon\":\"1700033411sec_thr_f_i6.gif\"},{\"sec_three_feature_title\":\"Coverage System\",\"sec_three_feature_icon\":\"1700033411sec_thr_f_i7.gif\"}]","section_four_title":"SMS MARKETING IS BENIFICIAL TO EVERY BUSINESS","section_four_description":"Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur.","section_four_features":"[{\"section_four_feature_des\":\"Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt.\"},{\"section_four_feature_des\":\"Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt.\"},{\"section_four_feature_des\":\"Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt.\"},{\"section_four_feature_des\":\"Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt.\"}]","section_four_bg_image_file_name":"1700033502sec_four.svg","section_five_bg_image_file_name":"1700033565sec_five.svg","section_five_title":"Lorem ipsum dolor sit amet, consectetur adipiscing elit.","section_five_sub_title":"Lorem ipsum dolor sit amet, consectetur adipiscing elit. Lorem ipsum dolor sit amet, consectetur adipiscing elit. Lorem ipsum dolor sit amet, consectetur adipiscing elit.","section_five_description":"Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.","contact_us_title":"CONTACT US","subscribe_title":"SUBSCRIBE TO NEWSLETTER","plan_title":"CHOOSE THE BEST PLAN","faq_title":"FREQUENTLY ASKED QUESTIONS","about_us_title":"ABOUT TEXT","about_us_description":"In today\u2019s fast-paced world, customers are constantly on-the-go and bombarded with advertising messages from multiple channels. To stand out and drive sales, you need to reach them where they are: on their phones. That\u2019s where SMS marketing comes in.\r\n\r\nWith our SMS marketing tool, you can easily send targeted, personalized messages to your customers. Whether you\u2019re promoting a sale, announcing new products, or sending a discount code, SMS marketing is a powerful way to increase engagement and drive sales.","bg_image_file_name":"1700033124_1.png","title":"A Bulk SMS Marketing Tool","description":"Most Flexible, User-friendly & Highly Secured Bulk SMS Marketing Application. Send Million SMS Per Day."}';
            \App\Models\Settings::insert([
                'admin_id'=>'1',
                'name'=>'template_en',
                'value'=>$template
            ]);
            $app_name = 'Text';
            \App\Models\Settings::insert([
                'admin_id'=>'1',
                'name'=>'app_name',
                'value'=>$app_name
            ]);
            $contact_info = '{"phone_number":"8801784396266","email_address":"picotechbd@gmail.com","address":"Modhure More, Kurigram, Bangladesh"}';
            \App\Models\Settings::insert([
                'admin_id'=>'1',
                'name'=>'contact_info',
                'value'=>$contact_info
            ]);
            $landing_page_status = 'enable';
            \App\Models\Settings::insert([
                'admin_id'=>'1',
                'name'=>'landing_page_status',
                'value'=>$landing_page_status
            ]);
            $registration_status = 'enable';
            \App\Models\Settings::insert([
                'admin_id'=>'1',
                'name'=>'registration_status',
                'value'=>$registration_status
            ]);
            $reseller_status  = 'enable';
            \App\Models\Settings::insert([
                'admin_id'=>'1',
                'name'=>'reseller_status',
                'value'=>$reseller_status
            ]);
            $notice_status = 'disable';
            \App\Models\Settings::insert([
                'admin_id'=>'1',
                'name'=>'notice_status',
                'value'=>$notice_status
            ]);
            $maintence_mode = 'disable';
            \App\Models\Settings::insert([
                'admin_id'=>'1',
                'name'=>'maintence_mode',
                'value'=>$maintence_mode
            ]);
            $local_setting = '{"thousand_separator":",","decimals":"0","language":"en","date_time_format":"d m Y","date_time_separator":"-","timezone":"Africa\/Abidjan","decimal_format":",","currency_symbol":"$","currency_code":"USD","currency_symbol_position":"before","direction":"ltr"}';
            \App\Models\Settings::insert([
                'admin_id'=>'1',
                'name'=>'local_setting',
                'value'=>$local_setting
            ]);

            $faqs = [
               [
                'id' => '1',
                'question' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit?',
                'answer' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit?',
                'status' => 'active',
                'created_at'=>now(),
                'updated_at'=>now()
               ],
               [
                'id' => '2',
                'question' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit?',
                'answer' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit?',
                'status' => 'active',
                'created_at'=>now(),
                'updated_at'=>now()
               ],
               [
                'id' => '3',
                'question' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit?',
                'answer' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit?',
                'status' => 'active',
                'created_at'=>now(),
                'updated_at'=>now()
               ],
               [
                'id' => '4',
                'question' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit?',
                'answer' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit?',
                'status' => 'active',
                'created_at'=>now(),
                'updated_at'=>now()
               ]
            ];
            FAQ::insert($faqs);

                $pages = [
                    [
                        'id'=> '1',
                        'admin_id'=>'1',
                        'url'=>'terms-conditions',
                        'name'=>'Terms & Conditions',
                        'title'=>'Terms & Conditions',
                        'description'=>'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum. Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum. Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum. Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum. Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum. Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.',
                        'status'=>'published',
                        'position'=>'footer',
                        'created_at'=>now(),
                        'updated_at'=>now()
                    ],
                    [
                        'id'=> '2',
                        'admin_id'=>'1',
                        'url'=>'privacy-policy',
                        'name'=>'Privacy & Policy',
                        'title'=>'Privacy & Policy',
                        'description'=>'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum. Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum. Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum. Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum. Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum. Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.',
                        'status'=>'published',
                        'position'=>'footer',
                        'created_at'=>now(),
                        'updated_at'=>now()
                    ]
                    ];
                    Page::insert($pages);

    }
}
