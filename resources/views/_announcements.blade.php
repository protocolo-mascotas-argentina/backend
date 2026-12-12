@if(count($announcements) > 0)
<div class="bg-white dark:bg-gray-800 p-4 font-bold sm:max-w-7xl mx-auto">

  <h2 class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase tracking-wide">Avisos</h2>

  @foreach($announcements as $announcement)
  <div class="mt-3">
    @switch($announcement->type)
      @case(\App\Utils\Enums\AnnouncementType::NOTE->value)
      <x-announcements.note created_at="{{ $announcement->created_at->diffForHumans() }}">{{ $announcement->message }}</x-announcements.note>
      @break
      @case(\App\Utils\Enums\AnnouncementType::INFO->value)
      <x-announcements.info created_at="{{ $announcement->created_at->diffForHumans() }}">{{ $announcement->message }}</x-announcements.info>
      @break
      @case(\App\Utils\Enums\AnnouncementType::WARN->value)
      <x-announcements.warn created_at="{{ $announcement->created_at->diffForHumans() }}">{{ $announcement->message }}</x-announcements.warn>
      @break
      @case(\App\Utils\Enums\AnnouncementType::SUCCESS->value)
      <x-announcements.success created_at="{{ $announcement->created_at->diffForHumans() }}">{{ $announcement->message }}</x-announcements.success>
      @break
      @case(\App\Utils\Enums\AnnouncementType::DANGER->value)
      <x-announcements.danger created_at="{{ $announcement->created_at->diffForHumans() }}">{{ $announcement->message }}</x-announcements.danger>
      @break
    @endswitch
  </div>
  @endforeach

</div>
@endif
