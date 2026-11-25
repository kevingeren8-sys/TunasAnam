@props(['user'])

<div class="avatar">
  <span class="avatar-initial rounded-circle bg-label-primary">{{ $user->initials() }}</span>
</div>
