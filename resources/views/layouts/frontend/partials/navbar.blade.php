
<header class="site-header">
    <div class="header-inner">

        <div class="header-start">
            <button type="button" class="icon-btn icon-btn-plain d-xl-none" data-bs-toggle="offcanvas" data-bs-target="#leftSidebar" aria-controls="leftSidebar" aria-label="Open menu">
                <i class="fas fa-bars" aria-hidden="true"></i>
            </button>
            <a href="{{ route('home') }}" class="site-brand">{{ config('app.name', 'TeachYou') }}</a>
        </div>

        <div class="header-search d-none d-md-block">
            <i class="fas fa-search" aria-hidden="true"></i>
            
            <input type="search" placeholder="Search people, groups, events..."  aria-label="Search" 
          autocomplete="off">
        </div>

        <div class="header-end">

            <div class="dropdown">
                
                <button type="button" class="icon-btn" data-bs-toggle="dropdown" aria-expanded="false" 
                aria-label="Create">
                    <i class="fas fa-plus" aria-hidden="true"></i>                      
                </button>
                
                <div  class="dropdown-menu dropdown-menu-end app-menu app-menu-create">
                    
                    <div class="app-menu-head">Create</div>
                <button type="button" class="dropdown-item create-menu-item"  data-create="group">
                    
                    <span class="create-menu-tile tile-blue"><i class="fas fa-users" aria-hidden="true"></i></span>
                    <span><strong>Group</strong><small>Meet people with similar interests.</small></span>
                </button>
                
                <button type="button"  class="dropdown-item create-menu-item" data-create="page">
                    <span class="create-menu-tile tile-purple"><i  class="fas fa-flag" aria-hidden="true"></i></span>
                    <span><strong>Page</strong><small>Build a presence for your class or club.</small></span>
                </button>
                    
                    <button type="button" class="dropdown-item create-menu-item" data-create="event">
                         <span class="create-menu-tile tile-rose"><i class="fas fa-calendar-alt" aria-hidden="true"></i></span>
                        <span><strong>Event</strong><small>Plan webinars, workshops and meetups.</small></span>
                    </button>
                    
                        <button type="button" class="dropdown-item create-menu-item"  data-create="blog">
                                <span class="create-menu-tile tile-teal"><i class="fas fa-newspaper"  aria-hidden="true"></i></span>
                                 <span><strong>Blog</strong><small>Share articles and knowledge.</small></span>
                        </button>
                </div>
                
            </div>

            <div class="dropdown">
                
                <button type="button" class="icon-btn" 
                data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                    
                <i class="fas fa-bell" aria-hidden="true"></i>
                @if ($unreadNotifications > 0)
                    <span class="header-badge">{{ $unreadNotifications }}</span>
                @endif
                </button>
                <div class="dropdown-menu dropdown-menu-end app-menu app-menu-wide">
                    
                    <div class="app-menu-head">Notifications</div>
                    <div class="app-menu-scroll">
                        
                        @forelse ($navNotifications as $note)
                        <a href="#"  class="dropdown-item {{ $note['unread'] ? 'app-menu-unread' : '' }}">
                            
                            <img src="{{ $defaultAvatar }}" alt="" class="user-avatar avatar-md">
                            
                            <span class="app-menu-text">
                                
                                <strong>{{ $note['name'] }}</strong> {{ $note['text'] }}
                                 <span class="app-menu-time">{{ $note['time'] }}</span>
                            </span>
                            @if ($note['unread'])
                                 <span class="app-menu-dot" aria-hidden="true"></span>
                                <span class="visually-hidden">Unread</span>
                            @endif
                        </a>
                        @empty
                             <p  class="px-3 py-2 mb-0 small text-muted">No notifications yet.</p>
                             
                        @endforelse
                    </div>
                    
                    <a href="#" class="app-menu-foot">View all notifications</a>
                </div>
            </div>

            <div class="dropdown">
                <button   type="button" class="icon-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Messages">
                       <i class="fas fa-comment-dots" aria-hidden="true"></i>
                </button>
                
                <div class="dropdown-menu dropdown-menu-end app-menu app-menu-wide">
                    
                    <div class="app-menu-head">Chats</div>
                    
                    <div class="app-menu-scroll">
                        
                        
                        @forelse ($navMessages as $msg)
                        <a href="#" class="dropdown-item">
                            <img src="{{ $defaultAvatar }}" alt="" class="user-avatar avatar-md">
                            <span class="app-menu-text">
                                
                                <strong>{{ $msg['name'] }}</strong>
                                    <span class="app-menu-preview">{{ $msg['text'] }}</span>
                            </span>
                            <span class="app-menu-time">{{ $msg['time'] }}</span>
                                @if ($msg['unread'])
                                    <span class="app-menu-dot" aria-hidden="true"></span>
                                    <span class="visually-hidden">Unread</span>
                                @endif
                        </a>
                        @empty
                        
                            <p class="px-3 py-2 mb-0 small text-muted">No messages yet.</p>
                            
                        @endforelse
                    </div>
                    
                    
                    
                    <a href="#" class="app-menu-foot">
                        See all messages</a>
                </div>
            </div>
            
            

            <div  class="dropdown">
                <button type="button" class="header-profile-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                     aria-expanded="false" aria-label="Account menu">
                    
                    <img src="{{ $navUser['avatar'] }}" alt="" class="user-avatar avatar-sm">
                    
                </button>
                <div  class="dropdown-menu dropdown-menu-end app-menu app-menu-profile">
                    <a href="#" class="profile-menu-header">
                    <img src="{{ $navUser['avatar'] }}"   alt="image" class="user-avatar avatar-md">
                    <span>
                        
                    <strong>{{ $navUser['name'] }}</strong>
                    <small>{{ $navUser['handle'] }}</small>
                    </span>
                    </a>
                    <hr class="dropdown-divider">
                    
                    <a href="#" class="dropdown-item"><i class="fas fa-cog" aria-hidden="true"></i> My Account</a>
                    
                    <button type="button" class="dropdown-item theme-toggle-btn" id="themeToggle" role="switch" aria-checked="false">
                            <i class="fas fa-moon" aria-hidden="true"></i> Night mode
                            <span class="theme-switch" aria-hidden="true"></span>
                    </button>
                    
                    <hr class="dropdown-divider">
                    
                    <form method="POST" action="{{ route('logout') }}">
                        
                        @csrf
                        
                        <button type="submit" class="dropdown-item">
                         <i class="fas fa-sign-out-alt" aria-hidden="true"></i> Log Out
                        </button>
                    </form>
                    
                </div>
            </div>

        </div>
    </div>
    
</header>

