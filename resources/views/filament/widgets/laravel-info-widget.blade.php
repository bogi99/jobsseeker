<x-filament-widgets::widget class="fi-laravel-info-widget">
    <x-filament::section>
        <div class="flex flex-col gap-4">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <p class="text-lg text-gray-500 dark:text-gray-400">Laravel</p>
                    <p class="text-lg font-semibold text-gray-950 dark:text-white">
                        {{ $this->getLaravelVersion() }}
                    </p>
                </div>

                <div class="text-right">
                    <p class="text-lg text-gray-500 dark:text-gray-400">PHP</p>
                    <p class="text-base font-medium text-gray-950 dark:text-white">
                        {{ $this->getPhpVersion() }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap gap-3">
                

                
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
