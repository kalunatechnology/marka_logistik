<script setup>
import VNotification from "@/components/VNotification/Index.vue";
import VMarkaWordmark from "@/components/src/VMarkaWordmark.vue";
</script>

<template>
    <VNotification />
    <main class="min-h-screen w-full bg-[#F8FAFC] flex items-center justify-center p-4 sm:p-6 lg:p-8">
        <div class="w-full max-w-[1280px] h-auto lg:h-[calc(100vh-4rem)] lg:min-h-[640px] lg:max-h-[780px] bg-white rounded-[24px] border border-[#E2E8F0] flex flex-col lg:flex-row overflow-hidden shadow-[0_8px_32px_rgba(15,23,42,0.05)]">
            <!-- Left Visual Scene Carousel -->
            <div
                class="w-full lg:w-[420px] shrink-0 text-white relative overflow-hidden min-h-[280px] sm:min-h-[340px] lg:min-h-0 lg:h-full"
                style="background: linear-gradient(180deg, #163D64 0%, #0876CD 48%, #8BCBFB 100%);"
            >
                <div class="absolute inset-0" aria-hidden="true">
                    <div class="mk-visual-track">
                        <div class="mk-visual-slide">
                            <div class="mk-photo-composition">
                                <div
                                    class="absolute left-[47.1%] top-0 h-[47.9%] w-[32%] bg-contain bg-center bg-no-repeat opacity-80 mix-blend-multiply"
                                    style="background-image: url('/brand/marka-logomark-legacy.svg');"
                                />
                            </div>
                        </div>
                        <div
                            class="mk-visual-slide bg-[position:50%_center]"
                            style="background-image: url('/login/marka-workspace-scene.svg');"
                        />
                    </div>
                </div>

                <div class="absolute inset-0 bg-gradient-to-b from-[#0A1A48]/35 via-transparent to-[#0A1A48]/60 pointer-events-none" />

                <div class="relative z-10 h-full min-h-[280px] sm:min-h-[340px] lg:min-h-0 flex flex-col justify-between p-7 sm:p-9 lg:p-10">
                    <div class="flex items-center gap-2.5">
                        <VMarkaWordmark class="h-auto w-[148px] lg:w-[170px] text-white drop-shadow-[0_2px_10px_rgba(0,0,0,0.2)]" />
                    </div>

                    <div class="mt-auto flex items-end justify-between gap-4">
                        <p class="max-w-[220px] text-[22px] sm:text-[24px] font-semibold leading-[1.1] tracking-[-0.02em] text-white drop-shadow-[0_2px_10px_rgba(0,0,0,0.22)]">
                            Stay managed.
                            <br />
                            Everywhere
                        </p>
                        <div class="mb-1 flex items-center gap-2" aria-hidden="true">
                            <span class="mk-scene-indicator h-2 rounded-full bg-white" />
                            <span class="mk-scene-indicator h-2 rounded-full bg-white" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Auth Form Area -->
            <div class="w-full min-w-0 flex-1 flex flex-col px-6 py-7 sm:px-10 sm:py-9 lg:px-[56px] lg:py-[48px] bg-white">
                <div class="flex justify-end w-full">
                    <img
                        src="/brand/marka-logomark-legacy.svg"
                        alt="Marka Logomark"
                        class="w-12 h-12 sm:w-14 sm:h-14 lg:w-[68px] lg:h-[68px] object-contain shrink-0"
                    />
                </div>
                <div class="w-full flex-1 flex flex-col justify-end mt-6">
                    <slot />
                </div>
            </div>
        </div>
    </main>
</template>

<style scoped>
@keyframes mk-visual-carousel {
    0%, 42% { transform: translate3d(0, 0, 0); }
    50%, 92% { transform: translate3d(-50%, 0, 0); }
    100% { transform: translate3d(0, 0, 0); }
}
@keyframes mk-indicator-first {
    0%, 42%, 100% { width: 28px; opacity: 1; }
    50%, 92% { width: 8px; opacity: 0.55; }
}
@keyframes mk-indicator-second {
    0%, 42%, 100% { width: 8px; opacity: 0.55; }
    50%, 92% { width: 28px; opacity: 1; }
}
.mk-visual-track {
    display: flex;
    width: 200%;
    height: 100%;
    animation: mk-visual-carousel 16s cubic-bezier(0.76, 0, 0.24, 1) infinite;
    will-change: transform;
}
.mk-visual-slide {
    position: relative;
    width: 50%;
    height: 100%;
    flex: 0 0 50%;
    background-position: center;
    background-repeat: no-repeat;
    background-size: cover;
}
.mk-photo-composition {
    position: absolute;
    inset-block: 0;
    left: 50%;
    height: 100%;
    aspect-ratio: 1641 / 1101;
    transform: translateX(-50%);
    background: url('/login/marka-photo.webp') center / cover no-repeat;
}
.mk-scene-indicator:first-child {
    animation: mk-indicator-first 16s cubic-bezier(0.76, 0, 0.24, 1) infinite;
}
.mk-scene-indicator:last-child {
    animation: mk-indicator-second 16s cubic-bezier(0.76, 0, 0.24, 1) infinite;
}
</style>
