<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Homepage-only layout/CSS, scoped with a "wfh-" class prefix so it can
 * never collide with or override any shared/global style.css rule, and
 * is never loaded on any other page (this file's output only renders
 * on the Home page's own post_content).
 */
return <<<'HTML'
<style>
.wfh-package{background:var(--surface); border:2px solid var(--pink); box-shadow:var(--glow-pink); border-radius:var(--radius-lg); padding:40px; display:grid; grid-template-columns:1fr 1fr; gap:36px; align-items:center; position:relative;}
.wfh-package h3{font-size:1.4rem; font-weight:700; margin-top:6px;}
.wfh-package .price{font-family:'Noto Serif Bengali',serif; font-size:2.3rem; font-weight:800; color:var(--pink-light); margin:10px 0;}
.wfh-package .price span{font-size:.78rem; color:var(--ink-faint); font-family:'Hind Siliguri',sans-serif; font-weight:600; display:block; margin-top:2px;}
.wfh-features{list-style:none; padding:0; margin:0; display:flex; flex-direction:column; gap:11px;}
.wfh-features li{display:flex; gap:10px; align-items:flex-start; font-size:.88rem; color:var(--ink-soft);}
.wfh-features li svg{width:18px; height:18px; stroke:var(--blue-light); fill:none; stroke-width:2; flex:none; margin-top:2px;}
.wfh-features .muted-note{font-size:.78rem; color:var(--ink-faint); margin-top:4px;}
@media (max-width:820px){.wfh-package{grid-template-columns:1fr;}}

.wfh-kit{background:var(--surface); border:1px solid var(--border); border-radius:var(--radius-lg); padding:40px; display:grid; grid-template-columns:.85fr 1.15fr; gap:36px; align-items:center;}
.wfh-kit-visual{background:var(--grad); border-radius:var(--radius-md); padding:40px 26px; text-align:center; box-shadow:var(--glow-pink);}
.wfh-kit-visual .ico{width:56px; height:56px; margin:0 auto 16px; background:rgba(255,255,255,.2); box-shadow:none;}
.wfh-kit-visual h4{color:#fff; font-size:1.25rem; font-weight:700;}
.wfh-kit-visual span{color:rgba(255,255,255,.85); font-size:.75rem; letter-spacing:.06em; text-transform:uppercase; display:block; margin-top:8px;}
.wfh-kit-content ul{list-style:none; padding:0; margin:18px 0 0; display:flex; flex-direction:column; gap:11px;}
.wfh-kit-content li{display:flex; gap:10px; align-items:flex-start; font-size:.88rem; color:var(--ink-soft);}
.wfh-kit-content li svg{width:18px; height:18px; stroke:var(--blue-light); fill:none; stroke-width:2; flex:none; margin-top:2px;}
@media (max-width:820px){.wfh-kit{grid-template-columns:1fr;}}

.wfh-tabs{display:flex; flex-wrap:wrap; justify-content:center; gap:8px; margin-bottom:24px;}
.wfh-tab{background:var(--surface); border:1px solid var(--border); padding:8px 18px; border-radius:999px; color:var(--ink-soft); font-size:.82rem; font-weight:600; cursor:pointer; font-family:inherit;}
.wfh-tab.is-active{background:var(--grad); color:#fff; border-color:transparent;}
.wfh-work-grid{display:grid; grid-template-columns:repeat(3,1fr); gap:18px;}
.wfh-work-tile{border:1px solid var(--border); border-radius:16px; overflow:hidden; background:var(--surface); text-decoration:none; display:block; transition:transform .18s ease, border-color .18s ease;}
.wfh-work-tile:hover{transform:translateY(-4px); border-color:var(--pink);}
.wfh-work-thumb{aspect-ratio:4/3; display:flex; align-items:center; justify-content:center; background:linear-gradient(135deg,var(--surface-2),var(--bg-2)); color:var(--pink-light);}
.wfh-work-thumb svg{width:34px; height:34px; stroke:currentColor; fill:none; stroke-width:1.6;}
.wfh-work-tile span{display:block; padding:12px 14px; font-size:.86rem; font-weight:700; color:var(--ink-soft);}
@media (max-width:720px){.wfh-work-grid{grid-template-columns:1fr 1fr;}}
@media (max-width:460px){.wfh-work-grid{grid-template-columns:1fr;}}

.wfh-spotlight{background:var(--grad); border-radius:var(--radius-lg); padding:44px; text-align:center; box-shadow:var(--glow-blue);}
.wfh-spotlight .eyebrow{color:rgba(255,255,255,.85);}
.wfh-spotlight h2, .wfh-spotlight p{color:#fff;}
.wfh-spotlight p{max-width:560px; margin:12px auto 0;}
.wfh-spotlight .btn-primary{background:#fff; color:var(--purple); margin-top:22px;}

.wfh-academy{background:var(--surface); border:1px solid var(--border); border-radius:var(--radius-lg); padding:40px;}
.wfh-course-grid{display:grid; grid-template-columns:repeat(3,1fr); gap:18px; margin-top:26px;}
.wfh-course-tile{border:1px solid var(--border); border-radius:16px; padding:24px 18px; text-align:center; background:var(--bg-2);}
.wfh-course-tile h4{font-size:.98rem; font-weight:700;}
@media (max-width:720px){.wfh-course-grid{grid-template-columns:1fr;}}

.wfh-final{text-align:center; max-width:640px; margin:0 auto;}
.wfh-contact-details{margin-top:18px; font-size:.92rem; color:var(--ink-soft); display:none;}
.wfh-contact-details.is-open{display:block;}
.wfh-contact-details a{color:var(--blue-light); font-weight:700;}
</style>

<div class="hero wrap">
  <div class="hero-glow-1"></div><div class="hero-glow-2"></div>
  <div class="hero-grid">
    <div>
      <span class="eyebrow">আপনার ব্যবসার বিশ্বস্ত গ্রোথ পার্টনার</span>
      <h1>আপনি ব্যবসা সামলান, <span class="grad-text">ব্র্যান্ড তৈরির দায়িত্ব আমাদের।</span></h1>
      <p class="lead">ওয়েবসাইট থেকে মার্কেটিং, ডিজাইন থেকে বিজনেস স্ট্র্যাটেজি — আপনার ব্যবসাকে একটি শক্তিশালী ও প্রফেশনাল ব্র্যান্ড হিসেবে গড়ে তুলতে Women&rsquo;s Fight কাজ করে আপনার নিজস্ব গ্রোথ টিম হিসেবে।</p>
      <div class="hero-ctas">
        <a class="btn btn-primary" href="##LINK:contact##">আপনার গ্রোথ জার্নি শুরু করুন</a>
        <a class="btn btn-ghost" href="##LINK:ai-agent##">AI দিয়ে অডিয়েন্স বিশ্লেষণ করুন</a>
      </div>
      <div class="hero-stats">
        <div><b>৩৬০°</b><span>বিজনেস সলিউশন</span></div>
        <div><b>AI Powered</b><span>স্মার্ট প্রযুক্তি</span></div>
        <div><b>Dedicated</b><span>গ্রোথ টিম</span></div>
        <div><b>০২</b><span>অফিস ব্রাঞ্চ</span></div>
      </div>
    </div>
    <div class="hero-visual">
      <div class="ring"></div><div class="ring2"></div>
      <div class="card photo"><img src="##HERO_IMG##" srcset="##HERO_SRCSET##" sizes="(max-width: 980px) 340px, 520px" width="1103" height="1103" alt="Women's Fight — Ramganj, Lakshmipur-এর ডিজিটাল মার্কেটিং টিম" decoding="async" fetchpriority="high"></div>
      <div class="float f1"><span class="dot"></span>Strategy-First Approach</div>
      <div class="float f2"><span class="dot"></span>Dedicated Growth Team</div>
    </div>
  </div>
</div>

<section class="tight wrap">
  <div class="section-head center">
    <span class="eyebrow">বাস্তবতা</span>
    <h2>ব্যবসা আছে, সম্ভাবনা আছে — কিন্তু সঠিক পরিকল্পনা আছে তো?</h2>
    <p>ভালো পণ্য কিংবা সার্ভিস থাকাই যথেষ্ট নয়। একটি ব্যবসাকে এগিয়ে নিতে প্রয়োজন সঠিক ব্র্যান্ডিং, মার্কেটিং, প্রযুক্তি এবং ধারাবাহিক পরিকল্পনা।</p>
  </div>
  <div class="feat-grid">
    <div class="feat"><span class="eyebrow" style="font-size:.7rem;">০১ / কাস্টমার</span><h3>পর্যাপ্ত কাস্টমার নেই?</h3><p>ভালো পণ্য থাকা সত্ত্বেও সঠিক মানুষের কাছে পৌঁছাতে পারছেন না।</p></div>
    <div class="feat"><span class="eyebrow" style="font-size:.7rem;">০২ / ব্র্যান্ডিং</span><h3>ব্র্যান্ডিংয়ের অভাব?</h3><p>প্রতিযোগীদের থেকে নিজের ব্যবসাকে আলাদা করতে পারছেন না।</p></div>
    <div class="feat"><span class="eyebrow" style="font-size:.7rem;">০৩ / মার্কেটিং</span><h3>বিজ্ঞাপনে কাঙ্ক্ষিত ফলাফল নেই?</h3><p>মার্কেটিং হচ্ছে, কিন্তু সঠিক পরিকল্পনা নেই।</p></div>
    <div class="feat"><span class="eyebrow" style="font-size:.7rem;">০৪ / টিম</span><h3>নির্ভরযোগ্য টিম নেই?</h3><p>সব কাজ একা পরিচালনা করতে হচ্ছে।</p></div>
    <div class="feat"><span class="eyebrow" style="font-size:.7rem;">০৫ / প্রযুক্তি</span><h3>ডিজিটাল সিস্টেম নেই?</h3><p>ব্যবসার দৈনন্দিন কাজ গুছিয়ে রাখা কঠিন হচ্ছে।</p></div>
    <div class="feat"><span class="eyebrow" style="font-size:.7rem;">০৬ / গ্রোথ</span><h3>কীভাবে এগোবেন বুঝছেন না?</h3><p>ব্যবসা বড় করার সুস্পষ্ট রোডম্যাপ প্রয়োজন।</p></div>
  </div>
  <p style="text-align:center; margin-top:28px; font-size:1.02rem; color:var(--ink-soft); font-weight:600;">আলাদা আলাদা সমাধান নয়, আপনার ব্যবসার প্রয়োজন একটি সমন্বিত গ্রোথ টিম।</p>
</section>

<section class="tight wrap">
  <div class="section-head center">
    <span class="eyebrow">সীমিত সুযোগ — মাত্র ১০০ জন উদ্যোক্তার জন্য</span>
    <h2>একটি পূর্ণাঙ্গ গ্রোথ টিম, আপনার ব্যবসার জন্য।</h2>
    <p>ডিজাইনার, ভিডিও এডিটর, ওয়েব ডেভেলপার ও ডিজিটাল মার্কেটার আলাদাভাবে নিয়োগ না করেই একটি সমন্বিত টিমের মাধ্যমে আপনার ব্যবসার ডিজিটাল কার্যক্রম পরিচালনা করুন।</p>
  </div>
  <div class="wfh-package">
    <div>
      <span class="eyebrow">GROWTH PARTNERSHIP</span>
      <h3>আপনার ব্যবসা। আমাদের পরিকল্পনা।</h3>
      <div class="price">৳৫,৯৯৯ <span>/ মাস</span></div>
      <p style="color:var(--ink-soft); font-size:.92rem;">ওয়েবসাইট থেকে মার্কেটিং — সম্পূর্ণ সমাধান একসাথে।</p>
      <a class="btn btn-primary" href="##LINK:price##" style="margin-top:18px; display:inline-block;">প্যাকেজ ও রেজিস্ট্রেশন দেখুন →</a>
    </div>
    <div>
      <ul class="wfh-features">
        <li><svg><use href="#i-check"/></svg>ওয়েবসাইট তৈরি — লঞ্চের জন্য সম্পূর্ণ রেডি, একদম ফ্রি</li>
        <li><svg><use href="#i-check"/></svg>ল্যান্ডিং পেজ</li>
        <li><svg><use href="#i-check"/></svg>সম্পূর্ণ ডিজিটাল মার্কেটিং</li>
        <li><svg><use href="#i-check"/></svg>সম্পূর্ণ সোশ্যাল মিডিয়া ম্যানেজমেন্ট</li>
        <li><svg><use href="#i-check"/></svg>মাসিক মনিটরিং</li>
        <li><svg><use href="#i-check"/></svg>Paid Ads চালালে আলাদা সার্ভিস চার্জ নেই</li>
        <li><svg><use href="#i-check"/></svg><strong>Business Kit ফ্রি</strong></li>
      </ul>
      <p class="muted-note">ডোমেইন ও হোস্টিং এই প্যাকেজে অন্তর্ভুক্ত নয়। অন্যান্য বিদ্যমান প্যাকেজও Price পেজে অপরিবর্তিত আছে।</p>
    </div>
  </div>
</section>

<section class="tight wrap">
  <div class="section-head">
    <span class="eyebrow">সার্ভিস ও টুলস</span>
    <h2>আপনার ব্যবসার প্রতিটি প্রয়োজন, একটি নির্ভরযোগ্য ঠিকানায়।</h2>
    <p>আমরা শুধু কাজ সম্পন্ন করি না, প্রতিটি সার্ভিসকে আপনার ব্যবসার লক্ষ্য অনুযায়ী পরিকল্পিতভাবে উপস্থাপন করি।</p>
  </div>
  <div class="svc-grid">
    <a class="svc-card" href="##LINK:digital-marketing##">
      <h3>ডিজিটাল মার্কেটিং</h3>
      <p>পরিকল্পিত মার্কেটিংয়ের মাধ্যমে সম্ভাব্য কাস্টমারের কাছে পৌঁছে যান।</p>
      <span class="go">বিস্তারিত দেখুন →</span>
    </a>
    <a class="svc-card" href="##LINK:website-development##">
      <h3>ওয়েবসাইট ডেভেলপমেন্ট</h3>
      <p>আপনার ব্যবসার জন্য তৈরি করুন একটি নির্ভরযোগ্য ডিজিটাল ঠিকানা।</p>
      <span class="go">বিস্তারিত দেখুন →</span>
    </a>
    <a class="svc-card" href="##LINK:landing-page##">
      <h3>ল্যান্ডিং পেজ</h3>
      <p>ক্যাম্পেইন বা প্রোডাক্ট লঞ্চ থেকে বেশি কনভার্সন আদায় করুন নির্দিষ্ট-লক্ষ্য পেজ দিয়ে।</p>
      <span class="go">বিস্তারিত দেখুন →</span>
    </a>
    <a class="svc-card" href="##LINK:video-production##">
      <h3>ভিডিও প্রোডাকশন</h3>
      <p>আকর্ষণীয় ভিডিওর মাধ্যমে আপনার ব্যবসার গল্প পৌঁছে দিন সঠিক মানুষের কাছে।</p>
      <span class="go">বিস্তারিত দেখুন →</span>
    </a>
    <a class="svc-card" href="##LINK:smm-service##">
      <h3>সোশ্যাল মিডিয়া ম্যানেজমেন্ট</h3>
      <p>পরিকল্পিত কনটেন্ট ও নিয়মিত পরিচালনার মাধ্যমে তৈরি করুন শক্তিশালী অনলাইন উপস্থিতি।</p>
      <span class="go">বিস্তারিত দেখুন →</span>
    </a>
    <a class="svc-card" href="##LINK:auto-motion##">
      <h3>বিজনেস অটোমেশন</h3>
      <p>স্মার্ট প্রযুক্তির মাধ্যমে ব্যবসার কাজ করুন আরও সহজ ও পরিকল্পিত।</p>
      <span class="go">বিস্তারিত দেখুন →</span>
    </a>
    <a class="svc-card" href="##LINK:ai-agency##">
      <h3>AI Agency</h3>
      <p>চ্যাটবট, কনটেন্ট টুল ও AI-চালিত মার্কেটিং অটোমেশন।</p>
      <span class="go">বিস্তারিত দেখুন →</span>
    </a>
    <a class="svc-card" href="##LINK:ai-agent##">
      <h3>AI Agent</h3>
      <p>লোকেশন অনুযায়ী সম্ভাব্য অ্যাড অডিয়েন্স বিনামূল্যে হিসাব করুন।</p>
      <span class="go">এখনই হিসাব করুন →</span>
    </a>
    <a class="svc-card" href="##LINK:product##">
      <h3>প্রোডাক্ট</h3>
      <p>আমাদের নিজস্ব SaaS প্রোডাক্ট লাইনআপ দেখুন।</p>
      <span class="go">বিস্তারিত দেখুন →</span>
    </a>
  </div>
</section>

<section class="tight wrap">
  <div class="section-head center">
    <span class="eyebrow">পোর্টফোলিও</span>
    <h2>প্রতিশ্রুতিতে নয়, আমাদের কাজেই আমাদের পরিচয়।</h2>
    <p>আমাদের তৈরি ডিজাইন, ভিডিও, ওয়েবসাইট ও ব্র্যান্ডিং প্রজেক্ট দেখে বুঝে নিন আপনার ব্যবসার জন্য আমরা কী করতে পারি।</p>
  </div>
  <div class="wfh-tabs" id="wfhTabs">
    <button type="button" class="wfh-tab is-active" data-cat="all">সব</button>
    <button type="button" class="wfh-tab" data-cat="design">ডিজাইন</button>
    <button type="button" class="wfh-tab" data-cat="video">ভিডিও</button>
    <button type="button" class="wfh-tab" data-cat="web">ওয়েব</button>
  </div>
  <div class="wfh-work-grid" id="wfhWorkGrid">
    <a class="wfh-work-tile" data-cat="web" href="##LINK:portfolio##"><div class="wfh-work-thumb"><svg><use href="#i-code"/></svg></div><span>ওয়েব ডিজাইন</span></a>
    <a class="wfh-work-tile" data-cat="design" href="##LINK:portfolio##"><div class="wfh-work-thumb"><svg><use href="#i-share"/></svg></div><span>সোশ্যাল ক্যাম্পেইন</span></a>
    <a class="wfh-work-tile" data-cat="video" href="##LINK:portfolio##"><div class="wfh-work-thumb"><svg><use href="#i-film"/></svg></div><span>ভিডিও প্রোডাকশন</span></a>
    <a class="wfh-work-tile" data-cat="design" href="##LINK:portfolio##"><div class="wfh-work-thumb"><svg><use href="#i-layers"/></svg></div><span>ব্র্যান্ড আইডেন্টিটি</span></a>
    <a class="wfh-work-tile" data-cat="web" href="##LINK:portfolio##"><div class="wfh-work-thumb"><svg><use href="#i-cursor"/></svg></div><span>ল্যান্ডিং পেজ</span></a>
    <a class="wfh-work-tile" data-cat="video" href="##LINK:portfolio##"><div class="wfh-work-thumb"><svg><use href="#i-mask"/></svg></div><span>অ্যানিমেশন</span></a>
  </div>
  <p class="muted-note" style="text-align:center; margin-top:14px; font-size:.82rem; color:var(--ink-faint);">প্রিভিউ লেআউট — প্রকৃত ক্লায়েন্ট প্রজেক্ট যোগ হলে সম্পূর্ণ পোর্টফোলিওতে দেখা যাবে।</p>
  <div style="text-align:center; margin-top:18px;"><a class="btn btn-ghost" href="##LINK:portfolio##">সম্পূর্ণ পোর্টফোলিও দেখুন →</a></div>
</section>

<section class="tight wrap">
  <div class="section-head center">
    <span class="eyebrow">বিজনেস কিট</span>
    <h2>ব্যবসা পরিচালনা করুন অনুমানে নয়, সঠিক সিস্টেমে।</h2>
    <p>একজন উদ্যোক্তার প্রতিদিনের কাজকে আরও সহজ, পরিকল্পিত ও প্রফেশনাল করতে Women&rsquo;s Fight নিয়ে এসেছে প্রয়োজনীয় Business Resources।</p>
  </div>
  <div class="wfh-kit">
    <div class="wfh-kit-visual">
      <div class="ico sm"><svg><use href="#i-gift"/></svg></div>
      <h4>Business Operating System</h4>
      <span>Entrepreneur Resources</span>
    </div>
    <div class="wfh-kit-content">
      <span class="eyebrow">BUSINESS KIT — ফ্রি</span>
      <h3 style="font-size:1.2rem; margin-top:8px;">Growth Partnership প্যাকেজের সাথে সম্পূর্ণ ফ্রি</h3>
      <ul>
        <li><svg><use href="#i-check"/></svg>৩০ দিনের Content Plan</li>
        <li><svg><use href="#i-check"/></svg>Customer Database Sheet</li>
        <li><svg><use href="#i-check"/></svg>Customer Reply Templates</li>
        <li><svg><use href="#i-check"/></svg>Facebook Page Optimization Checklist</li>
        <li><svg><use href="#i-check"/></svg>WhatsApp Business Optimization Checklist</li>
      </ul>
      <a class="btn btn-ghost" href="##LINK:price##" style="margin-top:18px; display:inline-block;">প্যাকেজ দেখুন</a>
    </div>
  </div>
</section>

<section class="tight alt">
  <div class="wrap">
    <div class="section-head">
      <span class="eyebrow">কেন Women&rsquo;s Fight</span>
      <h2>আমরা শুধু এজেন্সি নই, আপনার ব্যবসার গ্রোথ পার্টনার।</h2>
      <p>একটি ডিজাইন কিংবা একটি ভিডিও তৈরি করেই আমাদের দায়িত্ব শেষ নয়। আপনার ব্যবসাকে একটি প্রফেশনাল ব্র্যান্ড হিসেবে গড়ে তুলতে আমরা পরিকল্পিতভাবে কাজ করি।</p>
    </div>
    <div class="feat-grid">
      <div class="feat"><div class="ico sm"><svg><use href="#i-users"/></svg></div><h3>Dedicated Growth Team</h3></div>
      <div class="feat"><div class="ico sm"><svg><use href="#i-route"/></svg></div><h3>Strategy-Based Execution</h3></div>
      <div class="feat"><div class="ico sm"><svg><use href="#i-layers"/></svg></div><h3>Complete Business Solutions</h3></div>
      <div class="feat"><div class="ico sm"><svg><use href="#i-target"/></svg></div><h3>Customized Business Planning</h3></div>
      <div class="feat"><div class="ico sm"><svg><use href="#i-bulb"/></svg></div><h3>AI-Powered Solutions</h3></div>
      <div class="feat"><div class="ico sm"><svg><use href="#i-chart"/></svg></div><h3>Regular Performance Monitoring</h3></div>
    </div>
  </div>
</section>

<section class="tight wrap">
  <div class="wfh-spotlight">
    <span class="eyebrow">স্মার্ট বিজনেস টুল</span>
    <h2>AI Agent — অডিয়েন্স ক্যালকুলেটর</h2>
    <p>লোকেশন অনুযায়ী সম্ভাব্য অ্যাড অডিয়েন্স বিনামূল্যে হিসাব করুন — সঠিক পরিকল্পনা নিয়ে ক্যাম্পেইন শুরু করুন।</p>
    <a class="btn btn-primary" href="##LINK:ai-agent##">এখনই হিসাব করুন →</a>
  </div>
</section>

<section class="tight wrap">
  <div class="wfh-academy">
    <div class="section-head center" style="margin-bottom:0;">
      <span class="eyebrow">Women's Fight Academy</span>
      <h2>দক্ষতা অর্জন করুন, নিজের পরিচয় তৈরি করুন।</h2>
      <p>প্রযুক্তি ও ডিজিটাল দক্ষতা অর্জনের মাধ্যমে আত্মনির্ভরতার যাত্রা শুরু করুন Women's Fight Academy-এর সঙ্গে।</p>
    </div>
    <div class="wfh-course-grid">
      <div class="wfh-course-tile"><div class="ico sm" style="margin:0 auto 12px;"><svg><use href="#i-form"/></svg></div><h4>Computer Operator Course</h4></div>
      <div class="wfh-course-tile"><div class="ico sm" style="margin:0 auto 12px;"><svg><use href="#i-edit"/></svg></div><h4>Graphic Design</h4></div>
      <div class="wfh-course-tile"><div class="ico sm" style="margin:0 auto 12px;"><svg><use href="#i-megaphone"/></svg></div><h4>Digital Marketing</h4></div>
    </div>
    <div style="text-align:center; margin-top:24px;"><a class="btn btn-ghost" href="/womens-fight-academy/">Academy দেখুন →</a></div>
  </div>
</section>

<section class="tight wrap">
  <div class="wfh-final">
    <h2>আপনার ব্যবসার পরবর্তী অধ্যায় শুরু হোক আমাদের সঙ্গে।</h2>
    <p style="margin-top:14px;">নতুন ব্যবসা শুরু করতে চান অথবা বর্তমান ব্যবসাকে একটি শক্তিশালী ব্র্যান্ড হিসেবে গড়ে তুলতে চান? আপনার প্রয়োজন অনুযায়ী সঠিক পরিকল্পনা নিয়ে Women's Fight রয়েছে আপনার পাশে।</p>
    <button type="button" class="btn btn-primary" id="wfhCtaBtn" style="margin-top:20px;">আজই আমাদের সঙ্গে কথা বলুন ↗</button>
    <div class="wfh-contact-details" id="wfhCtaDetails">
      Call / WhatsApp: <a href="tel:+8801748133740">+880 1748-133740</a><br>
      <a href="##LINK:contact##">যোগাযোগ ফর্ম পূরণ করুন →</a>
    </div>
  </div>
</section>

<script>
(function(){
	var tabs = document.getElementById('wfhTabs');
	var grid = document.getElementById('wfhWorkGrid');
	if (tabs && grid) {
		tabs.addEventListener('click', function(e){
			var btn = e.target.closest('.wfh-tab');
			if (!btn) { return; }
			tabs.querySelectorAll('.wfh-tab').forEach(function(t){ t.classList.remove('is-active'); });
			btn.classList.add('is-active');
			var cat = btn.getAttribute('data-cat');
			grid.querySelectorAll('.wfh-work-tile').forEach(function(tile){
				tile.style.display = (cat === 'all' || tile.getAttribute('data-cat') === cat) ? '' : 'none';
			});
		});
	}

	var ctaBtn = document.getElementById('wfhCtaBtn');
	var ctaDetails = document.getElementById('wfhCtaDetails');
	if (ctaBtn && ctaDetails) {
		ctaBtn.addEventListener('click', function(){
			ctaDetails.classList.toggle('is-open');
		});
	}
})();
</script>
HTML;
