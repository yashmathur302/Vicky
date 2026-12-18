
<aside  id="leftSidebar" class="offcanvas offcanvas-start left-sidebar" tabindex="-1" aria-label="Main menu">
   
<div class="offcanvas-header d-xl-none">
    
<span class="site-brand">{{ $appName }}</span>

<button type="button" class="btn-close"  data-bs-dismiss="offcanvas"  aria-label="Close"></button>
</div>

<div class="offcanvas-body">
<nav class="left-sidebar-nav" aria-label="Primary">
@foreach ($navItems as $item)
<a @class(['left-sidebar-link', 'active' => $item['active']])  href="{{ $item['href'] }}"  @if ($item['active']) aria-current="page" @endif>

<i class="fas {{ $item['icon'] }} icon-{{ $item['tone'] }}"></i>
                     
<span>{{ $item['label'] }}</span>
</a>
@endforeach

</nav>

<div  class="left-sidebar-heading">More</div>


<nav class="left-sidebar-nav left-sidebar-nav-sm" aria-label="Secondary">
    
<a class="left-sidebar-link" href="#">
<i class="fas fa-gear"></i>

<span>Settings</span>
</a>
<a class="left-sidebar-link" href="#">
<i class="fas fa-circle-question"></i>

<span>Support</span>
</a>
</nav>

<div class="left-sidebar-footer">
    
            
<a href="#">About</a>
<a href="#">Privacy</a>
<a href="#">Terms</a>
<a href="#">Contact</a>
            
<p>&copy; {{ $currentYear }} {{ $appName }}</p>
</div>
        
</div>
</aside>
