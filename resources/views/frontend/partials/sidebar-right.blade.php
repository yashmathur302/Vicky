

<aside class="sidebar-right-section d-none d-lg-block" aria-label="Suggestions">

{{-- suggestions--}}
<section class="app-card people-suggestions-section">
<div class="people-suggestions-header">
<h2>People you may know</h2>
{{-- will link this to the real suggestions page --}}
<a href="#">See all</a>
</div>

<div class="people-suggestions-list">
@forelse ($suggestions as $person)

    <div class="people-suggestions-item">
        <img src="{{ $person->avatar_url }}"  alt="" class="user-avatar avatar-md" loading="lazy">
        
        <div class="people-suggestions-details">
            <strong>{{ $person->name }}</strong>
            <small>{{ '@' . $person->username }} </small>
        </div>
        <button type="button" class="people-suggestions-follow" data-follow="{{ $person->id }}">Follow</button>
    </div>
    
@empty

    <p class="people-suggestions-empty">No suggestions right now.</p>
@endforelse
</div>

</section>


{{-- online now dummy --}}
<section class="app-card online-users-section">
    <div class="online-users-header">
        <h2> Online now</h2></div>

    <div class="online-users-grid">
        @foreach ($onlineNow as $name)
        
        <a href="#" class="sidebar-avatar-wrap" title="{{ $name }}">
            
            <img src="{{ asset('frontend/images/default-avatar.svg') }}" alt="{{ $name }}" class="user-avatar avatar-md" 
                loading="lazy">
            <span class="sidebar-online-status" aria-label="Online"></span>
        </a>
        @endforeach
        
    </div>
    
</section>

</aside>
