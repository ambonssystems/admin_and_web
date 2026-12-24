{{-- Phone or webcam barcode scan. A USB or Bluetooth scanner needs none of this: it types the code and presses Enter. --}}
<x-modal id="scanModal" title="Scan a barcode" :footer="false">
    <video id="scanVideo" playsinline muted class="w-full rounded-2xl bg-ink aspect-[4/3] object-cover"></video>
    <p id="scanMsg" role="status" class="text-sm text-mute mt-3">Point the camera at the barcode on the box.</p>
</x-modal>
