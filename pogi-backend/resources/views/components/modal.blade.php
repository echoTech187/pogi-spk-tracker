@props([
    'id',
    'title' => '',
    'subtitle' => '',
    'icon' => 'info',
    'iconBg' => 'bg-emerald-100 text-[#16b3ac]',
    'avatarText' => null,
    'avatarId' => null,
    'titleId' => null,
    'subtitleId' => null,
    'maxWidth' => 'max-w-2xl',
    'closeAction' => '',
    'formId' => null,
    'formOnsubmit' => null,
    'headingTag' => 'h2',
])

<x-drawer-bottom
  mode="modal"
  :id="$id"
  :title="$title"
  :subtitle="$subtitle"
  :icon="$icon"
  :icon-bg="$iconBg"
  :avatar-text="$avatarText"
  :avatar-id="$avatarId"
  :title-id="$titleId"
  :subtitle-id="$subtitleId"
  :max-width="$maxWidth"
  :close-action="$closeAction"
  :form-id="$formId"
  :form-onsubmit="$formOnsubmit"
  :heading-tag="$headingTag"
>
  {{ $slot }}

  @if(isset($footer))
    <x-slot:footer>
      {{ $footer }}
    </x-slot:footer>
  @endif
</x-drawer-bottom>
