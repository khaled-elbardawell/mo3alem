@props(['html' => ''])

<div {{ $attributes->class('min-w-0 overflow-x-auto wrap-anywhere text-base leading-8 text-slate-700 [&_h1]:mt-8 [&_h1]:mb-4 [&_h1]:text-3xl [&_h1]:font-black [&_h2]:mt-8 [&_h2]:mb-3 [&_h2]:text-2xl [&_h2]:font-black [&_h2]:text-slate-900 [&_h3]:mt-6 [&_h3]:mb-3 [&_h3]:text-xl [&_h3]:font-bold [&_p]:my-4 [&_ul]:my-4 [&_ul]:list-disc [&_ul]:ps-6 [&_ol]:my-4 [&_ol]:list-decimal [&_ol]:ps-6 [&_li]:my-2 [&_a]:font-bold [&_a]:text-violet-700 [&_a]:underline [&_a]:underline-offset-4 [&_strong]:font-black [&_blockquote]:my-4 [&_blockquote]:border-s-4 [&_blockquote]:border-violet-200 [&_blockquote]:ps-4 [&_pre]:overflow-x-auto [&_pre]:rounded-xl [&_pre]:bg-slate-100 [&_pre]:p-4 [&_table]:w-full [&_td]:border [&_td]:border-slate-200 [&_td]:p-2 [&_th]:border [&_th]:border-slate-200 [&_th]:p-2 [&_img]:max-w-full') }}>
    {{ $html }}
</div>
