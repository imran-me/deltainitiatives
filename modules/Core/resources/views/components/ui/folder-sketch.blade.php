{{--
    <x-ui.folder-sketch name="migration" />
    The drawing on a page inside <x-ui.folder>: SVG children for a viewBox of 0 0 120 156, drawn
    with currentColor (ink) plus the folder-* accent classes in app.css. Only the top strip
    (about y 6–46) shows above the frosted pocket, so each drawing keeps its key shapes there.
    The names come from Modules\Core\Support\FolderSketch (keyword match on the deliverable).
--}}
@props(['name' => 'report'])
@switch($name)
    @case('flow')
        <rect x="8" y="10" width="26" height="14" rx="3" />
        <rect x="47" y="10" width="26" height="14" rx="3" />
        <rect x="86" y="10" width="26" height="14" rx="3" class="folder-ink-accent" stroke-width="1.6" />
        <path d="M34 17h10M41 14l3 3-3 3M73 17h10M80 14l3 3-3 3" />
        <path d="M60 24v6" />
        <path d="M60 30l9 8-9 8-9-8z" class="folder-ink-accent" fill="currentColor" fill-opacity=".08" />
        <path d="M51 38H33M36 35l-3 3 3 3" />
        <circle cx="27" cy="38" r="5" class="folder-fill-accent" stroke="none" />
        <path d="M69 38h30V27M96 30l3-3 3 3" />
        @break

    @case('app')
        <rect x="10" y="8" width="100" height="44" rx="4" />
        <path d="M10 16h100" />
        <circle cx="15.5" cy="12" r="1.3" fill="currentColor" stroke="none" />
        <circle cx="20" cy="12" r="1.3" fill="currentColor" stroke="none" />
        <circle cx="24.5" cy="12" r="1.3" fill="currentColor" stroke="none" />
        <rect x="10" y="16" width="22" height="36" fill="currentColor" fill-opacity=".08" stroke="none" />
        <path d="M15 23h12M15 29h9M15 35h11" />
        <rect x="38" y="21" width="28" height="7" rx="3.5" class="folder-fill-accent" stroke="none" />
        <rect x="88" y="21" width="16" height="7" rx="3.5" class="folder-fill-green" stroke="none" />
        <circle cx="100.5" cy="24.5" r="2.3" class="folder-fill-paper" stroke="none" />
        <rect x="38" y="33" width="30" height="14" rx="2" />
        <path d="M42 43l5-4 5 2 6-6" class="folder-ink-accent" />
        <rect x="73" y="33" width="31" height="14" rx="2" />
        <circle cx="88.5" cy="40" r="4" />
        <path d="M88.5 36a4 4 0 0 1 4 4" class="folder-ink-accent" stroke-width="2" />
        @break

    @case('code')
        <rect x="10" y="8" width="100" height="44" rx="4" fill="currentColor" stroke="none" />
        <circle cx="16" cy="13.5" r="1.4" class="folder-fill-accent" stroke="none" />
        <circle cx="21" cy="13.5" r="1.4" class="folder-fill-paper" stroke="none" opacity=".5" />
        <circle cx="26" cy="13.5" r="1.4" class="folder-fill-paper" stroke="none" opacity=".5" />
        <g stroke-width="2.4">
            <path d="M17 22h12" class="folder-ink-mint" />
            <path d="M33 22h24" class="folder-ink-paper" opacity=".75" />
            <path d="M23 29h18" class="folder-ink-paper" opacity=".75" />
            <path d="M45 29h16" class="folder-ink-mint" />
            <path d="M23 36h28" class="folder-ink-paper" opacity=".75" />
            <path d="M29 43h16" class="folder-ink-mint" />
        </g>
        <text x="91" y="35" font-size="13" text-anchor="middle" class="folder-text-mint">&lt;/&gt;</text>
        @break

    @case('support')
        <rect x="10" y="9" width="56" height="19" rx="7" />
        <path d="M20 28v6l7-6" />
        <path d="M18 16h40M18 22h26" />
        <path d="M82 23v-4a10 10 0 0 1 20 0v4" stroke-width="1.6" />
        <rect x="78" y="20" width="6" height="10" rx="2" fill="currentColor" stroke="none" />
        <rect x="100" y="20" width="6" height="10" rx="2" fill="currentColor" stroke="none" />
        <path d="M103 30c0 3-3 5-8 5" />
        <rect x="40" y="34" width="70" height="16" rx="7" class="folder-fill-accent" fill-opacity=".25" stroke="none" />
        <rect x="40" y="34" width="70" height="16" rx="7" class="folder-ink-accent" />
        <path d="M48 40h46M48 45h28" class="folder-ink-accent" />
        @break

    @case('review')
        <rect x="12" y="10" width="8" height="8" rx="1.5" />
        <path d="M13.8 14l2 2 4-4.5" class="folder-ink-accent" stroke-width="1.6" />
        <path d="M26 14h40" />
        <rect x="12" y="23" width="8" height="8" rx="1.5" />
        <path d="M13.8 27l2 2 4-4.5" class="folder-ink-accent" stroke-width="1.6" />
        <path d="M26 27h34" />
        <rect x="12" y="36" width="8" height="8" rx="1.5" />
        <path d="M26 40h38" />
        <circle cx="90" cy="24" r="13" class="folder-fill-accent" fill-opacity=".18" stroke="none" />
        <circle cx="90" cy="24" r="13" stroke-width="2" />
        <path d="M99.5 33.5l9 9" class="folder-ink-accent" stroke-width="3.4" />
        <path d="M84 24l4 4 7-8" class="folder-ink-accent" stroke-width="1.8" />
        @break

    @case('settings')
        <path d="M12 14h44" />
        <rect x="80" y="9" width="24" height="10" rx="5" class="folder-fill-green" stroke="none" />
        <circle cx="98.5" cy="14" r="3.4" class="folder-fill-paper" stroke="none" />
        <path d="M12 29h34" />
        <rect x="80" y="24" width="24" height="10" rx="5" />
        <circle cx="85.5" cy="29" r="3.4" fill="currentColor" stroke="none" />
        <path d="M12 44h40" />
        <rect x="80" y="39" width="24" height="10" rx="5" class="folder-fill-green" stroke="none" />
        <circle cx="98.5" cy="44" r="3.4" class="folder-fill-paper" stroke="none" />
        <circle cx="66" cy="29" r="4.5" class="folder-ink-accent" stroke-width="1.6" />
        <path d="M66 21.5v2.5M66 34v2.5M58.5 29h2.5M71 29h2.5M60.7 23.7l1.8 1.8M69.5 32.5l1.8 1.8M60.7 34.3l1.8-1.8M69.5 25.5l1.8-1.8" class="folder-ink-accent" stroke-width="1.6" />
        @break

    @case('migration')
        <path d="M11 12v26a13 4.5 0 0 0 26 0V12" fill="currentColor" fill-opacity=".06" />
        <ellipse cx="24" cy="12" rx="13" ry="4.5" />
        <path d="M11 25a13 4.5 0 0 0 26 0" />
        <path d="M83 12v26a13 4.5 0 0 0 26 0V12" class="folder-ink-accent folder-fill-accent" fill-opacity=".2" stroke-width="1.6" />
        <ellipse cx="96" cy="12" rx="13" ry="4.5" class="folder-ink-accent" stroke-width="1.6" />
        <path d="M83 25a13 4.5 0 0 0 26 0" class="folder-ink-accent" stroke-width="1.6" />
        <path d="M43 25h30" stroke-dasharray="3 3.5" />
        <path d="M70 20.5l5 4.5-5 4.5" class="folder-ink-accent" stroke-width="1.8" />
        <rect x="50" y="22.5" width="5" height="5" rx="1" class="folder-fill-accent" stroke="none" />
        <rect x="60" y="22.5" width="5" height="5" rx="1" fill="currentColor" stroke="none" />
        @break

    @case('training')
        <path d="M60 4v4" />
        <rect x="18" y="8" width="84" height="34" rx="2" />
        <rect x="24" y="12" width="24" height="3.5" rx="1.75" fill="currentColor" stroke="none" />
        <path d="M26 35l10-8 9 4 12-11" class="folder-ink-accent" stroke-width="1.8" />
        <path d="M70 20h24M70 26h18M70 32h22" />
        <path d="M44 52l8-10M76 52l-8-10" />
        @break

    @case('logo')
        <circle cx="60" cy="29" r="22" stroke-dasharray="2 3" opacity=".5" />
        <path d="M34 29h52M60 5v48" stroke-dasharray="2 3" opacity=".35" />
        <path d="M60 11l19 32H41z" stroke-width="2" />
        <path d="M60 23l9 15H51z" class="folder-fill-accent" stroke="none" />
        <circle cx="38" cy="43" r="1.6" fill="currentColor" stroke="none" />
        <circle cx="82" cy="43" r="1.6" fill="currentColor" stroke="none" />
        <circle cx="60" cy="11" r="1.6" fill="currentColor" stroke="none" />
        @break

    @case('palette')
        <rect x="12" y="10" width="20" height="20" rx="4" fill="currentColor" stroke="none" />
        <rect x="38" y="10" width="20" height="20" rx="4" class="folder-fill-green" stroke="none" />
        <rect x="64" y="10" width="20" height="20" rx="4" class="folder-fill-accent" stroke="none" />
        <rect x="90" y="10" width="20" height="20" rx="4" />
        <text x="12" y="47" font-size="15" class="folder-text-sans">Aa</text>
        <path d="M42 38h58M42 44h44" />
        @break

    @case('launch')
        <rect x="10" y="8" width="54" height="42" rx="3" />
        <circle cx="24" cy="18" r="4" class="folder-fill-accent" stroke="none" />
        <path d="M14 39l13-11 9 7 10-9 14 13" />
        <path d="M16 45h30" />
        <path d="M78 21l20-10v32l-20-10z" fill="currentColor" fill-opacity=".1" />
        <rect x="72" y="21" width="6" height="12" rx="1.5" />
        <path d="M75 33l2 9" />
        <path d="M103 20a9 9 0 0 1 0 14M107 16a14 14 0 0 1 0 22" class="folder-ink-accent" stroke-width="1.6" />
        @break

    @case('sales')
        <path d="M20 8h80l6 10H14z" class="folder-fill-accent" fill-opacity=".35" />
        <path d="M14 18a5.75 5 0 0 0 11.5 0a5.75 5 0 0 0 11.5 0a5.75 5 0 0 0 11.5 0a5.75 5 0 0 0 11.5 0a5.75 5 0 0 0 11.5 0a5.75 5 0 0 0 11.5 0a5.75 5 0 0 0 11.5 0a5.75 5 0 0 0 11.5 0" />
        <path d="M18 24v26M102 24v26M12 50h96" />
        <rect x="26" y="30" width="16" height="20" rx="1" />
        <circle cx="38" cy="41" r="1" fill="currentColor" stroke="none" />
        <rect x="52" y="28" width="42" height="14" rx="1" />
        <text x="73" y="38" font-size="7" text-anchor="middle" class="folder-text-accent">OPEN</text>
        @break

    @case('persona')
        <circle cx="30" cy="19" r="9" />
        <path d="M14 48a16 14 0 0 1 32 0" />
        <rect x="56" y="8" width="50" height="26" rx="8" class="folder-ink-accent" stroke-width="1.6" />
        <path d="M64 34l-4 7 10-7" class="folder-ink-accent" stroke-width="1.6" />
        <text x="81" y="27.5" font-size="16" text-anchor="middle" class="folder-text-accent">?</text>
        <path d="M58 46h46" />
        @break

    @case('plan')
        <path d="M12 6v46M40 6v46M68 6v46M96 6v46" stroke-dasharray="2 3" opacity=".35" />
        <rect x="12" y="11" width="34" height="7" rx="3.5" class="folder-fill-green" stroke="none" />
        <rect x="30" y="22" width="40" height="7" rx="3.5" class="folder-fill-accent" stroke="none" />
        <rect x="52" y="33" width="34" height="7" rx="3.5" fill="currentColor" fill-opacity=".2" stroke="none" />
        <rect x="74" y="44" width="34" height="7" rx="3.5" />
        <circle cx="101" cy="18" r="8" class="folder-ink-accent" stroke-width="1.6" />
        <path d="M97 18l3 3 5-6" class="folder-ink-accent" stroke-width="1.8" />
        @break

    @case('prototype')
        <rect x="12" y="6" width="32" height="48" rx="5" />
        <path d="M24 10h8" />
        <rect x="16" y="14" width="24" height="15" rx="1" />
        <path d="M16 14l24 15M40 14l-24 15" opacity=".45" />
        <path d="M16 34h24M16 39h17" />
        <rect x="16" y="44" width="24" height="6" rx="3" class="folder-fill-accent" stroke="none" />
        <path d="M66 20l18 10 18-10-18-10z" class="folder-fill-accent" fill-opacity=".35" stroke="none" />
        <path d="M66 20l18-10 18 10v20l-18 10-18-10z" class="folder-ink-accent" stroke-width="1.6" />
        <path d="M66 20l18 10 18-10M84 30v20" class="folder-ink-accent" stroke-width="1.6" />
        @break

    @case('certificate')
        <rect x="10" y="8" width="100" height="42" rx="2" />
        <rect x="14" y="12" width="92" height="34" rx="1" opacity=".4" />
        <rect x="38" y="16" width="44" height="4" rx="2" fill="currentColor" stroke="none" />
        <path d="M28 26h64M34 32h44M42 38h28" />
        <path d="M86 48l-3 9M96 48l3 9" class="folder-ink-accent" stroke-width="2" />
        <circle cx="91" cy="42" r="8" class="folder-fill-green" stroke="none" />
        <path d="M87.5 42l2.5 2.5 4.5-5" class="folder-ink-paper" stroke-width="1.6" />
        @break

    @case('website')
        <rect x="8" y="8" width="104" height="44" rx="4" />
        <path d="M8 17h104" />
        <circle cx="13.5" cy="12.5" r="1.3" fill="currentColor" stroke="none" />
        <circle cx="18" cy="12.5" r="1.3" fill="currentColor" stroke="none" />
        <circle cx="22.5" cy="12.5" r="1.3" fill="currentColor" stroke="none" />
        <rect x="30" y="10" width="52" height="5" rx="2.5" opacity=".6" />
        <rect x="14" y="23" width="40" height="4.5" rx="2.25" fill="currentColor" stroke="none" />
        <path d="M14 33h44M14 39h36" />
        <rect x="14" y="43" width="20" height="6" rx="3" class="folder-fill-accent" stroke="none" />
        <rect x="70" y="22" width="36" height="10" rx="5" />
        <text x="79" y="29.3" font-size="5.6" text-anchor="middle">EN</text>
        <rect x="87" y="23.5" width="17.5" height="7" rx="3.5" class="folder-fill-green" stroke="none" />
        <text x="95.75" y="29.2" font-size="5.6" text-anchor="middle" class="folder-text-bn folder-text-paper">বাং</text>
        <rect x="66" y="36" width="40" height="13" rx="1.5" fill="currentColor" fill-opacity=".08" />
        @break

    @case('cms')
        <rect x="10" y="8" width="100" height="44" rx="3" />
        <path d="M10 17h100" />
        <text x="16" y="15" font-size="6.5">B</text>
        <text x="24" y="15" font-size="6.5" font-style="italic">I</text>
        <text x="31" y="15" font-size="6.5" text-decoration="underline">U</text>
        <path d="M40 10.5v5" opacity=".4" />
        <path d="M45 11h9M45 13.5h6M45 16h8" opacity=".7" stroke-width="1" />
        <rect x="16" y="21" width="44" height="4.5" rx="2.25" fill="currentColor" stroke="none" />
        <path d="M16 31h86M16 37h70" />
        <path d="M89 33.5v7" class="folder-ink-accent" stroke-width="1.6" />
        <rect x="16" y="41" width="22" height="9" rx="1" />
        <path d="M18 48l5-4 3 2 4-3 6 5" opacity=".6" />
        <path d="M44 45h40" />
        @break

    @case('hosting')
        <rect x="10" y="9" width="46" height="11" rx="2" />
        <rect x="10" y="23" width="46" height="11" rx="2" />
        <rect x="10" y="37" width="46" height="11" rx="2" />
        <path d="M15 14.5h18M15 28.5h18M15 42.5h18" />
        <circle cx="49" cy="14.5" r="1.8" class="folder-fill-accent" stroke="none" />
        <circle cx="49" cy="28.5" r="1.8" class="folder-fill-accent" stroke="none" />
        <circle cx="49" cy="42.5" r="1.8" class="folder-fill-accent" stroke="none" />
        <path d="M56 28.5h14" class="folder-ink-accent" stroke-dasharray="2.5 2.5" />
        <circle cx="89" cy="28" r="17" class="folder-fill-accent" fill-opacity=".15" />
        <ellipse cx="89" cy="28" rx="7.5" ry="17" />
        <path d="M72 28h34M75 19h28M75 37h28" />
        @break

    @case('speed')
        <rect x="12" y="6" width="30" height="48" rx="5" />
        <text x="17" y="16" font-size="6">3G</text>
        <path d="M31 15v-1.5M34 15v-3M37 15v-4.5" stroke-width="1.5" />
        <rect x="17" y="22" width="20" height="4" rx="2" />
        <rect x="17" y="22" width="13" height="4" rx="2" class="folder-fill-accent" stroke="none" />
        <path d="M17 32h20M17 37h14" opacity=".6" />
        <path d="M58 44a26 26 0 0 1 52 0" stroke-width="1.6" />
        <path d="M58 44a26 26 0 0 1 13-22.5" class="folder-ink-accent" stroke-width="3.2" />
        <path d="M84 18v4M66.4 26.4l2.8 2.8M101.6 26.4l-2.8 2.8" />
        <path d="M84 44l13-15" class="folder-ink-accent" stroke-width="2.2" />
        <circle cx="84" cy="44" r="3" fill="currentColor" stroke="none" />
        @break

    @case('survey')
        <rect x="12" y="9" width="64" height="45" rx="3" />
        <rect x="34" y="5" width="20" height="7" rx="2" fill="currentColor" stroke="none" />
        <text x="17" y="21" font-size="6.5">Q1</text>
        <path d="M29 19h40" />
        <circle cx="20" cy="28" r="2.6" class="folder-fill-accent" />
        <path d="M26 28h34" />
        <circle cx="20" cy="36" r="2.6" />
        <path d="M26 36h28" />
        <circle cx="20" cy="44" r="2.6" />
        <path d="M26 44h38" />
        <path d="M98 40c-8-9-11-14-11-19a11 11 0 0 1 22 0c0 5-3 10-11 19z" class="folder-ink-accent" stroke-width="1.6" />
        <circle cx="98" cy="21" r="4" class="folder-fill-accent" stroke="none" />
        <path d="M88 46h20" stroke-dasharray="2 2.5" opacity=".6" />
        @break

    @case('chart')
        <path d="M14 8v44h94" />
        <rect x="22" y="36" width="10" height="16" fill="currentColor" fill-opacity=".12" />
        <rect x="38" y="28" width="10" height="24" fill="currentColor" fill-opacity=".12" />
        <rect x="54" y="32" width="10" height="20" fill="currentColor" fill-opacity=".12" />
        <rect x="70" y="20" width="10" height="32" fill="currentColor" fill-opacity=".12" />
        <rect x="86" y="13" width="10" height="39" fill="currentColor" fill-opacity=".12" />
        <path d="M27 31l16-8 16 4 16-12 16-6" class="folder-ink-accent" stroke-width="1.6" />
        @break

    @case('literature')
        <rect x="10" y="38" width="44" height="9" rx="1.5" />
        <rect x="14" y="29" width="38" height="9" rx="1.5" class="folder-fill-accent" fill-opacity=".45" />
        <rect x="11" y="20" width="40" height="9" rx="1.5" />
        <path d="M18 20v9M44 38v9M22 29v9" opacity=".5" />
        <text x="62" y="16" font-size="7" class="folder-text-accent">[1]</text>
        <path d="M77 14h31M62 22h46M62 28h38" />
        <text x="62" y="40" font-size="7" class="folder-text-accent">[2]</text>
        <path d="M77 38h27M62 46h42" />
        @break

    @default
        {{-- report --}}
        <rect x="12" y="10" width="44" height="5" rx="2.5" fill="currentColor" stroke="none" />
        <path d="M12 24h56M12 31h50M12 38h54M12 45h44" />
        <circle cx="90" cy="31" r="14" />
        <path d="M90 31V17a14 14 0 0 1 13.3 18.3z" class="folder-fill-accent" stroke="none" />
@endswitch
