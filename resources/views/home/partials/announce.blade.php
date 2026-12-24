@php
  $announcementText = trim((string) ($layoutAnnouncement ?? ($storeSettings['announcement'] ?? '')));
@endphp
@if($announcementText !== '')
<div class="announce" id="announceBar" role="region" aria-label="Store announcement">
  <span>{{ $announcementText }}</span>
  <button type="button" id="announceDismiss" aria-label="Dismiss announcement">×</button>
</div>
@endif
