<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $lessons = [
            ['ar-home-start', 'ar', 'نقطة البداية', 'الحرفان ت و ن', 'مبتدئ', 8, 'ت ن ت ن نت تن نت تن ت ت ن ن تن نت'],
            ['ar-home-row', 'ar', 'الصف الأوسط', 'ا ل ب ي س ك م ط', 'مبتدئ', 10, 'تبت لنا بيت سلم كتاب كاتب باب بيت سلام'],
            ['ar-upper-row', 'ar', 'الصف العلوي', 'ض ص ث ق ف غ ع ه خ ح ج د', 'أساسي', 12, 'هدف حق فكر عقل علم صفحة خط جهد دقة'],
            ['ar-lower-row', 'ar', 'الصف السفلي', 'ئ ء ؤ ر ى ة و ز ظ', 'أساسي', 14, 'ورقة زهرة رؤية قراءة مدرسة مهارة سرعة'],
            ['ar-words', 'ar', 'كلمات شائعة', 'ربط الحروف بإيقاع ثابت', 'متوسط', 18, 'التعليم رحلة جميلة تبدأ بخطوة صغيرة وتتطور بالممارسة اليومية'],
            ['ar-sentences', 'ar', 'جمل متكاملة', 'السرعة مع المحافظة على الدقة', 'متوسط', 22, 'يكتب الطالب بتركيز، ويعيد أصابعه دائما إلى الصف الأوسط بعد كل كلمة.'],
            ['ar-punctuation', 'ar', 'الترقيم والمسافات', 'الفاصلة والنقطة وعلامة السؤال', 'متقدم', 24, 'هل تتدرب كل يوم؟ نعم، لأن الدقة أولا، ثم تأتي السرعة.'],
            ['ar-speed', 'ar', 'تحدي السرعة', 'نص عربي متنوع', 'تحدي', 30, 'التدريب القصير المنتظم يصنع فرقا كبيرا. حافظ على وضعية جلوس مريحة، وانظر إلى الشاشة، ودع أصابعك تتذكر مواقع الحروف.'],
            ['en-home-start', 'en', 'Home position', 'Keys F and J', 'Starter', 8, 'f j f j fj jf fj jf f f j j fj jf'],
            ['en-home-row', 'en', 'Home row', 'A S D F J K L', 'Beginner', 12, 'ask dad fall salad flask all sad lads'],
            ['en-upper-row', 'en', 'Top row', 'Q W E R T Y U I O P', 'Basic', 15, 'type write power quiet route your proper'],
            ['en-lower-row', 'en', 'Bottom row', 'Z X C V B N M', 'Basic', 17, 'move zoom cabin mix brave name cinema'],
            ['en-words', 'en', 'Common words', 'Build a steady rhythm', 'Intermediate', 22, 'practice every day and keep your hands relaxed while you type'],
            ['en-sentences', 'en', 'Full sentences', 'Balance speed and accuracy', 'Intermediate', 27, 'Small steps each day will help you type faster and make fewer mistakes.'],
            ['en-punctuation', 'en', 'Punctuation', 'Commas, periods and questions', 'Advanced', 30, 'Are you ready? Focus, breathe, and keep a smooth rhythm.'],
            ['en-speed', 'en', 'Speed challenge', 'A varied English passage', 'Challenge', 38, 'Consistent practice builds confident typing. Keep your eyes on the screen, return to the home row, and let accuracy lead your speed.'],
        ];
        $now = now();

        foreach ($lessons as $index => [$key, $language, $title, $subtitle, $level, $goalWpm, $content]) {
            $lessonId = DB::table('typing_lessons')->insertGetId([
                'public_key' => $key,
                'language' => $language,
                'title' => $title,
                'subtitle' => $subtitle,
                'level' => $level,
                'goal_wpm' => $goalWpm,
                'sort_order' => ($index % 8) + 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('typing_lesson_passages')->insert([
                'typing_lesson_id' => $lessonId,
                'public_key' => $key,
                'title' => null,
                'content' => $content,
                'sort_order' => 1,
                'content_version' => 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('typing_lessons')->whereIn('public_key', [
            'ar-home-start', 'ar-home-row', 'ar-upper-row', 'ar-lower-row',
            'ar-words', 'ar-sentences', 'ar-punctuation', 'ar-speed',
            'en-home-start', 'en-home-row', 'en-upper-row', 'en-lower-row',
            'en-words', 'en-sentences', 'en-punctuation', 'en-speed',
        ])->delete();
    }
};
