<x-layouts::app :title="$pdfDocument->name">
    <x-vieuw-pdf
        :title="$pdfDocument->name"
        :pdf-url="route('pdfs.file', $pdfDocument)"
        :page-names="$pdfDocument->page_names ?? []"
        :restrict-pdf-interaction="true"
        :searchable="true"
    />
</x-layouts::app>
