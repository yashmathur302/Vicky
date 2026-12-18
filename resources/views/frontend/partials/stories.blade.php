@php
    // TEMP SAMPLE DATA (design phase). Functionality phase me DB se aayega.
    $stories = [
        ['name' => 'Chris',  'seen' => false],
        ['name' => 'Robert',  'seen' => false],
        ['name' => 'Martin', 'seen' => false],
        ['name' => 'Bruce', 'seen' => true],
        ['name' => 'Tom',  'seen' => true],
        ['name' => 'Kat',  'seen' => true],
        ['name' => 'Ryan',  'seen' => true],
        ['name' => 'Alen', 'seen' => true],
    ];
    $storyAvatar = asset('frontend/images/default-avatar.svg');
@endphp

<section class="app-card stories-bar" aria-label="Stories">
    <button type="button" class="stories-arrow stories-arrow-prev" id="storiesPrev" aria-label="Previous stories" hidden>
        <i class="fas fa-chevron-left"></i>
    </button>

    <ul class="stories-track" id="storiesTrack">
        <li>
            <button type="button" class="story-item story-item-add">
                <span class="story-ring"><i class="fas fa-camera"></i></span>
                <span class="story-name">Create</span>
            </button>
        </li>
        @foreach ($stories as $story)
            <li>
                <a href="#" class="story-item">
                    <span class="story-ring {{ $story['seen'] ? 'is-seen' : '' }}">
                        <img src="{{ $storyAvatar }}" alt="">
                    </span>
                    <span class="story-name">{{ $story['name'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    <button type="button" class="stories-arrow stories-arrow-next" id="storiesNext" aria-label="Next stories" hidden>
        <i class="fas fa-chevron-right"></i>
    </button>
</section>