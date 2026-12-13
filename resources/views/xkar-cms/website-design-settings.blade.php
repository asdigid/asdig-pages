@php
    $xkarWebsiteDesign = \Illuminate\Support\Facades\DB::table('xkar_cms_settings')->where('key', 'website_design')->value('value') ?? 'current';
@endphp
<form id="website-design" method="post" action="{{ route('xkar.website-design.settings') }}" class="contact-form">
    @csrf
    <fieldset>
        <legend>Website Theme</legend>
        <label for="website-design-select">Website design</label>
        <select id="website-design-select" name="website_design">
            <option value="current" @selected(old('website_design', $xkarWebsiteDesign) === 'current')>Use current website theme</option>
            <option value="web-engineering" @selected(old('website_design', $xkarWebsiteDesign) === 'web-engineering')>Web Engineering</option>
        </select>
        @error('website_design') <p role="alert">{{ $message }}</p> @enderror
    </fieldset>
    <button type="submit" class="button">Save website theme</button>
</form>
