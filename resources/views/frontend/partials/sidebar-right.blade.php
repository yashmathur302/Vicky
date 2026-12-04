

<aside class="tc-aside d-none d-lg-block"  aria-label="Suggestions">

{{-- suggestions--}}
<section class="app-card tc-widget">
<div class="tc-widget__head">
<h2>People you may know</h2>
{{-- will link this to the real suggestions page --}}
<a href="#">See all</a>
</div>

@forelse ($suggestions as $person)

    <div class="tc-person">
        <img src="{{ $person->avatar_url }}"  alt="" class="user-avatar avatar-md" loading="lazy">
        
        <div class="tc-person__info">
            <strong>{{ $person->name }}</strong>
            <small>{{ '@' . $person->username }} </small>
        </div>
        <button  type="button"   class="tc-follow" data-follow="{{ $person->id }}">Follow</button>
    </div>
    
@empty

    <p class="tc-widget__empty">No suggestions right now.</p>
@endforelse

</section>


{{-- online now dummy --}}
<section class="app-card tc-widget">
    <div class="tc-widget__head">
        <h2> Online now</h2></div>

    <div class="tc-online-grid">
        @foreach ($onlineNow as $name)
        
        <a href="#" class="tc-av-wrap" title="{{ $name }}">
            
            <img src="{{ asset('frontend/images/default-avatar.svg') }}" alt="{{ $name }}" class="user-avatar avatar-md" 
                loading="lazy">
            <span class="tc-online" aria-label="Online"></span>
        </a>
        @endforeach
        
    </div>
    
</section>

</aside>
