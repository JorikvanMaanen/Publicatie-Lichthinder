<x-layouts::app :title="__('Richtlijn')">
    <x-vieuw-pdf
        :title="__('Lichthinder richtlijn')"
        :pdf-url="route('richtlijn.pdf')"
        :restrict-pdf-interaction="true"
        :searchable="true"
    />
</x-layouts::app>