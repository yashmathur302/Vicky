<?php

namespace App\Support;
use App\Models\Post;
use Illuminate\Support\Collection;

class PostFormatter
{
    public static function forFeed(
        Post $post, ?int $viewerId, ?string $myReaction, Collection $postReactions ): 
            array {
            [$media, $document] = self::extractMedia($post);

        $countsMap = $postReactions->pluck('total', 'likes_type')->map(fn ($count) => (int) $count)->toArray();
        $totalLikes   = array_sum($countsMap);
        $topReactions = array_slice(array_keys($countsMap), 0, 3);
        return self::buildPayload(
            [
            'id'=> $post->id,
            'author_id'=> $post->user_id,
            'author' => $post->user?->name ?? 'Unknown User',
            'avatar'  =>$post->user?->avatar_url,
            // 'time'=> $post->created_at?->diffForHumans() ?? '',
            'time'       => self::formatRelativeTime($post->created_at),
            'time_iso'   => $post->created_at?->copy()->utc()->toIso8601ZuluString() ?? '',
            'time_title' => $post->created_at?->format('d M Y, h:i A') ?? '',
            'is_edited'=> (bool) ($post->created_at && $post->updated_at && $post->updated_at->gt($post->created_at)),
            'audience'=> $post->privacy ?? 'public',
            'text' =>$post->caption ?? '',
            'feeling'=> $post->feeling ? 'feeling ' . ucfirst($post->feeling) : null,
            'location'=>$post->location_name,
            'media'  => $media,
            'document'=> $document,
            'likes'  =>$totalLikes,
            'user_reaction'=> $myReaction,
            'top_reactions'=> $topReactions,
            'reaction_counts'=> $countsMap,
            'comments_count'=> $post->comments_count ?? 0,
            'shares'=>  $post->share_count ?? 0,
            'comments'=>[],
        ], 
        $viewerId);
    }
    
    

    public static function forCreated(Post $post, $user, array $media, ?array $document): array
    {
        $createdAt = $post->created_at ?? now();

        return self::buildPayload([
            'id'=>$post->id,
            'author_id'=> $user->id,
            'author' => $user->name,
            'avatar'=> $user->avatar_url,
             'time'       => 'Just now',
            'time_iso'   => $createdAt->copy()->utc()->toIso8601ZuluString(),
            'time_title' => $createdAt->format('d M Y, h:i A'),
            'is_edited'=>false,
            'audience'=>$post->privacy ?? 'public',
            'text' => $post->caption ?? '',
            'feeling'=> $post->feeling ? 'feeling ' . ucfirst($post->feeling) : null,
            'location'=> $post->location_name,
            'media' => $media,
            'document'=> $document,
            'likes' => 0,
            'user_reaction'=> null,
            'top_reactions'=> [],
             'reaction_counts'=> [],
            'comments_count'=> 0,
            'shares'=> 0,
            'comments'=> [],
        ],  $user->id);
    }

    // public static function linkifyCaption(string $rawText): string{
        
    //     $linked = preg_replace_callback( '/(https?:\/\/[^\s]+|(?:www\.)?[a-zA-Z0-9.-]+\.[a-zA-Z]{2,6}[^\s]*)/i',
    //         function (array $matches): string {
    //              $url  = $matches[1];
    //             $href = stripos($url, 'http') !== 0 ? 'https://' . $url : $url;
    //             return '<a href="' . $href . '" target="_blank" rel="noopener noreferrer" class="text-primary text-decoration-none">' . $url . '</a>';
                
    //         },
    //         e($rawText)
    //     );

    //     return nl2br($linked);
        
    // }

    public static function linkifyCaption(?string $rawText): string
    {
        $normalized  = str_replace(["\r\n", "\r"], "\n", (string) $rawText);
        $escapedText = e($normalized);

        $linkedText = preg_replace_callback(
            '/(https?:\/\/[^\s]+|(?:www\.)?[a-zA-Z0-9.-]+\.[a-zA-Z]{2,6}[^\s]*)/i',
            function ($matches) {
                $url  = $matches[1];
                $href = strpos($url, 'http') !== 0 ? 'https://' . $url : $url;
                return '<a href="' . $href . '" target="_blank" rel="noopener noreferrer" class="text-primary text-decoration-none">' . $url . '</a>';
            },
            $escapedText
        );

        return str_replace("\n", '<br>', $linkedText);
    }

    private static function buildPayload(array $data, ?int $viewerId): array
    {
        $privacyOptions= config('posts.privacy', []);
        $reactionMeta = config('posts.reactions', []);
        $audience= $data['audience'] ?? 'public';
        $media = $data['media'] ?? [];
        $likesCount= (int) ($data['likes'] ?? 0);
        $userReaction= $data['user_reaction'] ?? null;
        $topKeys = $data['top_reactions'] ?? [];
        $rawCaption= $data['text'] ?? '';

        if (empty($topKeys) && $likesCount > 0) {
            $topKeys = ['like'];
        }

        $topReactionBadges = [];
        foreach ($topKeys as $type) {
        if (isset($reactionMeta[$type])) {
        $topReactionBadges[] = [
            'type'  => $type,
            'label' => $reactionMeta[$type]['label'],
        ];
        }
        }

        $activeReaction = ($userReaction && isset($reactionMeta[$userReaction])) ? [ 'type'  => $userReaction,
                'label' => $reactionMeta[$userReaction]['label'],
                'class' => $reactionMeta[$userReaction]['class'],
            ]  : null;

        return [
            'id'=> $data['id'],
            'author_id'=> $data['author_id'],
             'author'=> $data['author'],
            'avatar'=> ! empty($data['avatar']) ? $data['avatar'] : asset('frontend/images/default-avatar.svg'),
             'time'=> $data['time'],
             'time_iso'   => $data['time_iso'] ?? '',
            'time_title' => $data['time_title'] ?? '',
            'is_owner'=> $viewerId !== null && (int) $data['author_id'] === (int) $viewerId,
            'is_edited'=> (bool) ($data['is_edited'] ?? false),
            'audience' => $audience,
             'audience_icon'=> $privacyOptions[$audience]['icon'] ?? 'fa-earth-asia',
             'audience_title'=> ucfirst($audience),
            'privacy_options'=> $privacyOptions,
            'raw_caption' => $rawCaption,
            'linked_caption'=> self::linkifyCaption($rawCaption),
            'feeling'=> $data['feeling'] ?? null,
            'location'=> $data['location'] ?? null,
            'media' => $media,
             'shown_media'=> array_slice($media, 0, 4),
            'extra_media_count' => max(0, count($media) - 4),
          'document'=> $data['document'] ?? null,
            'likes'=> $likesCount,
            'user_reaction'=> $userReaction ?? '',
            'active_reaction'=> $activeReaction,
             'top_reactions' => $topReactionBadges,
            'reaction_counts'=> $data['reaction_counts'] ?? [],
            'comments_count'=> $data['comments_count'] ?? 0,
           'shares'=> $data['shares'] ?? 0,
            'comments'=> $data['comments'] ?? [],
        ];
    }

    private static function extractMedia(Post $post): array
    {
        $mediaList = [];
        $docFile   = null;


        foreach ($post->media as $media) {
            
            $fullUrl = asset('storage/posts/media/' . $media->media_url);

            if ($media->media_type === 'document') {
            $docFile = [
                'name' => basename($media->media_url),
                'ext'  => pathinfo($media->media_url, PATHINFO_EXTENSION),
                'size' => 'Document',
                'url'  => $fullUrl,
            ];
            } 
            else {
            $mediaList[] = [
                'type' => $media->media_type,
                'url'  => $fullUrl,
            ];
            }
        }

        return [$mediaList, $docFile];
    }

    private static function formatRelativeTime($timestamp): string
    {
        if (! $timestamp) {
            return '';
        }

        $diff = (int) $timestamp->diffInSeconds(now(), false);

        if ($diff < 60) {
            return 'Just now';
        }
        if ($diff < 3600) {
            return intdiv($diff, 60) . 'm';
        }
        if ($diff < 86400) {
            return intdiv($diff, 3600) . 'h';
        }
        if ($diff < 604800) {
            return intdiv($diff, 86400) . 'd';
        }

        return $timestamp->year === now()->year
            ? $timestamp->format('j M')
            : $timestamp->format('j M Y');
    }
    
}


