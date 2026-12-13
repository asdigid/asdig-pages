@php
    $logoId = \Illuminate\Support\Facades\DB::table('xkar_cms_settings')->where('key', 'website_logo_media_id')->value('value');
    $logos = \App\Support\XkarMediaUsage::library()->orderBy('name')->get(['id', 'name', 'path']);
    $selectedLogo = $logos->first(fn ($logo) => (string) $logo->id === (string) old('website_logo', $logoId));
    $logoUrl = $selectedLogo ? route('xkar.publishing.image', $selectedLogo->path) : '/xkar-website-header-transparent.svg';
@endphp
<section data-xkar-website-logo>
    <h2>Website logo</h2>
    @error('website_logo') <p role="alert">{{ $message }}</p> @enderror
    <form method="post" action="{{ route('xkar.publishing.website-logo') }}">
        @csrf
        <label for="xkar-website-logo">Logo from Media Library</label>
        <select name="website_logo" id="xkar-website-logo">
            <option value="" data-src="/xkar-website-header-transparent.svg">Default XKAR logo</option>
            @foreach ($logos as $logo)
                <option value="{{ $logo->id }}" data-src="{{ route('xkar.publishing.image', $logo->path) }}" @selected((string) ($selectedLogo->id ?? '') === (string) $logo->id)>{{ $logo->name }}</option>
            @endforeach
        </select>
        <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;margin:.75rem 0">
            <img src="{{ $logoUrl }}" alt="Website logo thumbnail" style="width:120px;height:45px;object-fit:contain;background:#f5f7fb;border-radius:4px">
            <button type="button" data-xkar-logo-preview aria-haspopup="dialog">Preview</button>
            <button type="submit" class="button">Save logo</button>
        </div>
    </form>
    <dialog aria-labelledby="xkar-logo-preview-title" style="width:min(34rem,90vw);border:1px solid var(--admin-border);border-radius:.75rem;background:var(--admin-surface);color:var(--admin-ink)">
        <h2 id="xkar-logo-preview-title">Website logo preview</h2>
        <img src="{{ $logoUrl }}" alt="Website logo preview" style="display:block;width:100%;height:10rem;object-fit:contain;background:#f5f7fb;border-radius:4px;margin-bottom:1rem">
        <form method="dialog"><button autofocus>Close</button></form>
    </dialog>
</section>
