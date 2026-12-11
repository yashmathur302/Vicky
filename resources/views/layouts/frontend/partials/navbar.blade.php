
<header class="site-header">
    <div class="header-inner">

        <div class="header-start">
            <button type="button" class="tc-icon-btn tc-icon-btn--plain d-xl-none" data-bs-toggle="offcanvas" data-bs-target="#leftSidebar" aria-controls="leftSidebar" aria-label="Open menu">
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
                
                <button type="button" class="tc-icon-btn" data-bs-toggle="dropdown" aria-expanded="false" 
                aria-label="Create">
                    <i class="fas fa-plus" aria-hidden="true"></i>                      
                </button>
                
                <div  class="dropdown-menu dropdown-menu-end tc-menu nav-menu-create">
                    
                    <div class="tc-menu__head">Create</div>
                <button type="button" class="dropdown-item create-menu-item"  data-create="group">
                    
                    <span class="create-tile tile-blue"><i class="fas fa-users" aria-hidden="true"></i></span>
                    <span><strong>Group</strong><small>Meet people with similar interests.</small></span>
                </button>
                
                <button type="button"  class="dropdown-item create-menu-item" data-create="page">
                    <span class="create-tile tile-purple"><i  class="fas fa-flag" aria-hidden="true"></i></span>
                    <span><strong>Page</strong><small>Build a presence for your class or club.</small></span>
                </button>
                    
                    <button type="button" class="dropdown-item create-menu-item" data-create="event">
                         <span class="create-tile tile-rose"><i class="fas fa-calendar-alt" aria-hidden="true"></i></span>
                        <span><strong>Event</strong><small>Plan webinars, workshops and meetups.</small></span>
                    </button>
                    
                        <button type="button" class="dropdown-item create-menu-item"  data-create="blog">
                                <span class="create-tile tile-teal"><i class="fas fa-newspaper"  aria-hidden="true"></i></span>
                                 <span><strong>Blog</strong><small>Share articles and knowledge.</small></span>
                        </button>
                </div>
                
            </div>

            <div class="dropdown">
                
                <button type="button" class="tc-icon-btn" 
                data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                    
                <i class="fas fa-bell" aria-hidden="true"></i>
                @if ($unreadNotifications > 0)
                    <span class="tc-badge">{{ $unreadNotifications }}</span>
                @endif
                </button>
                <div class="dropdown-menu dropdown-menu-end tc-menu nav-menu-list">
                    
                    <div class="tc-menu__head">Notifications</div>
                    <div class="tc-menu__list">
                        
                        @forelse ($navNotifications as $note)
                        <a href="#"  class="dropdown-item {{ $note['unread'] ? 'nav-item-unread' : '' }}">
                            
                            <img src="{{ $defaultAvatar }}" alt="" class="user-avatar avatar-md">
                            
                            <span class="nav-item-body">
                                
                                <strong>{{ $note['name'] }}</strong> {{ $note['text'] }}
                                 <span class="nav-item-time">{{ $note['time'] }}</span>
                            </span>
                            @if ($note['unread'])
                                 <span class="unread-dot" aria-hidden="true"></span>
                                <span class="visually-hidden">Unread</span>
                            @endif
                        </a>
                        @empty
                             <p  class="px-3 py-2 mb-0 small text-muted">No notifications yet.</p>
                             
                        @endforelse
                    </div>
                    
                    <a href="#" class="tc-menu__foot">View all notifications</a>
                </div>
            </div>

            <div class="dropdown">
                <button   type="button" class="tc-icon-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Messages">
                       <i class="fas fa-comment-dots" aria-hidden="true"></i>
                </button>
                
                <div class="dropdown-menu dropdown-menu-end tc-menu nav-menu-list">
                    
                    <div class="tc-menu__head">Chats</div>
                    
                    <div class="tc-menu__list">
                        
                        
                        @forelse ($navMessages as $msg)
                        <a href="#" class="dropdown-item">
                            <img src="{{ $defaultAvatar }}" alt="" class="user-avatar avatar-md">
                            <span class="nav-item-body">
                                
                                <strong>{{ $msg['name'] }}</strong>
                                    <span class="nav-item-preview">{{ $msg['text'] }}</span>
                            </span>
                            <span class="nav-item-time">{{ $msg['time'] }}</span>
                                @if ($msg['unread'])
                                    <span class="unread-dot" aria-hidden="true"></span>
                                    <span class="visually-hidden">Unread</span>
                                @endif
                        </a>
                        @empty
                        
                            <p class="px-3 py-2 mb-0 small text-muted">No messages yet.</p>
                            
                        @endforelse
                    </div>
                    
                    
                    
                    <a href="#" class="tc-menu__foot">
                        See all messages</a>
                </div>
            </div>
            
            

            <div  class="dropdown">
                <button type="button" class="profile-menu-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                     aria-expanded="false" aria-label="Account menu">
                    
                    <img src="{{ $navUser['avatar'] }}" alt="" class="user-avatar avatar-sm">
                    
                </button>
                <div  class="dropdown-menu dropdown-menu-end tc-menu nav-menu-profile">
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

