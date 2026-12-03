<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\LegalDocument;
use App\Models\Plan;
use App\Models\Testimonial;
use App\Services\LegalContent;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Auth;

/**
 * Public Salexo website. All content is managed in the Super Admin panel:
 * plans, testimonials, blogs, Terms & Conditions and Privacy Policy.
 */
class WebsiteController extends Controller
{
    public function home()
    {
        return view('website.home', [
            'activeNav' => 'home',
            'posts' => Blog::published()->limit(4)->get()->map->toWebsiteArray()->values(),
            'testimonials' => Testimonial::active()->orderBy('sort_order')->orderByDesc('testimonial_id')->get()
                ->map->toWebsiteArray()->values(),
        ]);
    }

    public function plans(SettingsService $settings)
    {
        $plans = Plan::forWebsite()->get();
        $maxDays = max(30, (int) $plans->max('duration_days'), $settings->trialDays());

        return view('website.plans', [
            'activeNav' => 'plans',
            'plans' => $plans,
            'maxDays' => $maxDays,
            'gstEnabled' => $settings->gstEnabled(),
            'gstRate' => $this->gstRateLabel($settings),
        ]);
    }

    public function blog()
    {
        return view('website.blog.index', [
            'activeNav' => 'blog',
            'posts' => Blog::published()->get()->map->toWebsiteArray()->values(),
        ]);
    }

    public function blogShow(string $slug)
    {
        $blog = Blog::published()->where('slug', $slug)->firstOrFail();
        $all = Blog::published()->get(['blog_id', 'slug', 'title', 'category', 'featured_image', 'description', 'content',
            'author_name', 'author_designation', 'read_minutes', 'published_at', 'created_at', 'tags']);

        $index = $all->search(fn ($row) => $row->blog_id === $blog->blog_id);
        $count = $all->count();
        $prev = $count > 1 ? $all[($index - 1 + $count) % $count] : null;
        $next = $count > 1 ? $all[($index + 1) % $count] : null;

        $others = $all->where('blog_id', '!=', $blog->blog_id);
        $related = $others->where('category', $blog->category)->concat($others->where('category', '!=', $blog->category))->take(3);

        return view('website.blog.show', [
            'activeNav' => 'blog',
            'blog' => $blog,
            'prev' => $prev,
            'next' => $next,
            'related' => $related->map->toWebsiteArray()->values(),
            'popularTags' => $all->flatMap->tag_list->countBy()->sortDesc()->keys()->take(8),
        ]);
    }

    public function terms()
    {
        return $this->legal(LegalDocument::TYPE_TERMS);
    }

    public function privacy()
    {
        return $this->legal(LegalDocument::TYPE_PRIVACY);
    }

    /** Website login page. The form posts to the existing clinic login (ClinicController@Loginstore). */
    public function login()
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        return view('website.auth.login', ['activeNav' => 'login']);
    }

    private function legal(string $type)
    {
        $document = LegalDocument::current($type);

        return view('website.legal', [
            'type' => $type,
            'document' => $document,
            'content' => $document ? LegalContent::forDisplay($document->content) : null,
            'title' => $document->title ?? LegalDocument::TYPES[$type],
        ]);
    }

    private function gstRateLabel(SettingsService $settings): string
    {
        $total = \App\Services\Money::toBasisPoints($settings->get('sgst_percent'))
            + \App\Services\Money::toBasisPoints($settings->get('cgst_percent'));

        return rtrim(rtrim(\App\Services\Money::fromPaise($total), '0'), '.') . '%';
    }
}
