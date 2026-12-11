{{-- The site's home page with the panel's unsaved theme applied, updated as fields change
     (the prism-theme-preview event from PrismCms\Filament\Pages\SiteSettings). --}}
<div
    wire:ignore
    x-data="{
        apply({ css, fonts }) {
            const doc = this.$refs.frame.contentDocument
            if (! doc) return
            let style = doc.getElementById('prism-theme-preview')
            if (! style) {
                style = doc.createElement('style')
                style.id = 'prism-theme-preview'
                doc.head.append(style)
            }
            style.textContent = css
            for (const href of fonts) {
                if (! [...doc.querySelectorAll('link[rel=stylesheet]')].some((link) => link.href === href)) {
                    const link = doc.createElement('link')
                    link.rel = 'stylesheet'
                    link.href = href
                    doc.head.append(link)
                }
            }
        },
    }"
    x-on:prism-theme-preview.window="apply($event.detail)"
>
    <p class="fi-sc-text" style="margin-bottom: 0.5rem">Preview of the home page. Changes show here before you save.</p>
    <iframe
        x-ref="frame"
        src="{{ $url }}"
        title="Preview of the home page"
        style="width: 100%; height: 28rem; border: 1px solid rgb(0 0 0 / 0.1); border-radius: 0.5rem"
    ></iframe>
</div>
