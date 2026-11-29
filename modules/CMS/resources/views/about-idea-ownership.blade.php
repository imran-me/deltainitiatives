{{-- /about/idea-ownership (spec §5, WP7). Approved wording only: never "partnered", never "protected by law".
     OWNER: confirm the exact Copyright Office sentence (spec §10). --}}
@php
    $bn = app()->getLocale() === 'bn';
    $url = fn (string $name, string $path) => \Illuminate\Support\Facades\Route::has($name) ? route($name) : url($path);
    $steps = $bn ? [
        ['label' => 'রসিদ', 'caption' => 'আইডিয়া জমা দিলেই একটি তারিখ ও সময়সহ রসিদ এবং একটি স্থায়ী আইডি (যেমন DI-2027-0042) পাবেন।'],
        ['label' => 'ফিঙ্গারপ্রিন্ট', 'caption' => 'জমা দেওয়া লেখা থেকে একটি ডিজিটাল ফিঙ্গারপ্রিন্ট তৈরি হয়। পরে লেখা বদলালে ফিঙ্গারপ্রিন্ট মিলবে না।'],
        ['label' => 'পাবলিক রেজিস্টার', 'caption' => 'যে কেউ আইডি দিয়ে যাচাই করতে পারেন: শিরোনাম, লেখক, তারিখ, ফিঙ্গারপ্রিন্ট।'],
    ] : [
        ['label' => 'Receipt', 'caption' => 'When you submit an idea you get a receipt with the date and time, and a permanent ID (for example DI-2027-0042).'],
        ['label' => 'Fingerprint', 'caption' => 'A digital fingerprint is made from the text you submitted. If the text is changed later, the fingerprint no longer matches.'],
        ['label' => 'Public register', 'caption' => 'Anyone can check an ID: title, author, date and fingerprint match.'],
    ];
@endphp
<x-layouts.public
    :title="$bn ? 'আইডিয়ার মালিকানা' : 'Idea ownership'"
    :description="$bn ? 'প্রতিটি আইডিয়া একটি তারিখযুক্ত রসিদ, আইডি ও ফিঙ্গারপ্রিন্ট পায়। এটি লেখকত্বের রেকর্ড, পেটেন্ট নয়।' : 'Every idea gets a dated receipt, an ID and a fingerprint. It is a record of authorship, not a patent.'">

    <x-ui.page-hero
        :eyebrow="$bn ? 'আইডিয়ার মালিকানা' : 'Idea ownership'"
        :title="$bn ? 'যার আইডিয়া, কৃতিত্ব তাঁর' : 'You keep the credit'"
        :lead="$bn ? 'প্রযুক্তির দ্রুত দুনিয়ায় আইডিয়া একটি সম্পদ, আর তা সহজেই চুরি হয়। তাই আমরা প্রতিটি আইডিয়ার লেখককে কৃতিত্ব দিই এবং তাঁর লেখকত্বের একটি তারিখযুক্ত রেকর্ড রাখি।' : 'In a fast-moving, tech-based world, ideas are assets, and they are easily taken. So we credit every idea to its author and keep a dated record of their authorship.'"
        :ctas="[
            ['label' => $bn ? 'রসিদ যাচাই করুন' : 'Verify a receipt', 'href' => $url('verify', '/verify')],
            ['label' => $bn ? 'আইডিয়া জমা দিন' : 'Submit an idea', 'href' => $url('ideas.create', '/submit-an-idea'), 'variant' => 'secondary'],
        ]" />

    <x-ui.section tone="mist" id="how" :eyebrow="$bn ? 'কীভাবে' : 'How it works'" :title="$bn ? 'তিনটি অংশ' : 'Three parts'">
        <x-ui.stepper :steps="$steps" :label="$bn ? 'লেখকত্বের রেকর্ড কীভাবে কাজ করে' : 'How the authorship record works'" />
    </x-ui.section>

    <x-ui.section id="limits" :eyebrow="$bn ? 'সীমা' : 'What it is, and is not'" :title="$bn ? 'স্পষ্ট করে বলি' : 'To be clear'">
        <div class="measure space-y-5">
            <p>{{ $bn ? 'এটি লেখকত্বের একটি তারিখযুক্ত রেকর্ড, পেটেন্ট বা আইনি নিবন্ধন নয়।' : 'This is a dated record of authorship, not a patent or legal registration.' }}</p>
            <p>{{ $bn ? 'আমরা বাংলাদেশ কপিরাইট অফিসের সঙ্গে একটি আনুষ্ঠানিক ব্যবস্থার দিকে কাজ করছি।' : 'We are working towards a formal arrangement with the Copyright Office Bangladesh.' }}</p>
            <p>{{ $bn ? 'আইডিয়াটি যেখানেই যাক, প্রতিটি ধাপে, প্রতিটি ব্রিফে লেখকের নাম থাকে।' : 'Wherever the idea goes, the author\'s name stays on it, at every stage and in every brief.' }}</p>
        </div>
    </x-ui.section>
</x-layouts.public>
