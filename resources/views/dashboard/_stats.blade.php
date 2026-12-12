<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($stats as $stat)
        <x-dashboard.stat
            :label="$stat['label']"
            :value="$stat['value']"
            :hint="$stat['hint']"
            :icon="$stat['icon']"
            :tone="$stat['tone']" />
    @endforeach
</div>
