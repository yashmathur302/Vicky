

<aside class="right-sidebar d-none d-lg-block"  aria-label="Suggestions">

{{-- suggestions--}}
<section class="app-card sidebar-widget">
<div class="sidebar-widget-head">
<h2>People you may know</h2>
{{-- will link this to the real suggestions page --}}
<a href="#">See all</a>
</div>

@forelse ($suggestions as $person)

    <div class="person-row">
        <img src="{{ $person->avatar_url }}"  alt="" class="user-avatar avatar-md" loading="lazy">
        
        <div class="person-info">
            <strong>{{ $person->name }}</strong>
            <small>{{ '@' . $person->username }} </small>
        </div>
        <button  type="button"   class="follow-btn" data-follow="{{ $person->id }}">Follow</button>
    </div>
    
@empty

    <p class="sidebar-widget-empty">No suggestions right now.</p>
@endforelse

</section>


{{-- online now dummy --}}
<section class="app-card sidebar-widget">
    <div class="sidebar-widget-head">
        <h2> Online now</h2></div>

    <div class="online-grid">
        @foreach ($onlineNow as $name)
        
        <a href="#" class="avatar-wrap" title="{{ $name }}">
            
            <img src="{{ asset('frontend/images/default-avatar.svg') }}" alt="{{ $name }}" class="user-avatar avatar-md" 
                loading="lazy">
            <span class="avatar-online-dot" aria-label="Online"></span>
        </a>
        @endforeach
        
    </div>
    
</section>

</aside>
