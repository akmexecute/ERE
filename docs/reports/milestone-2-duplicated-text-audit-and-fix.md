# ERE — Milestone 2 Homepage Duplicated Text Audit & Fix Report

**Project:** Ethiopian Real Estate Marketplace (ERE)  
**Repository:** `c:/Users/Akrem Mohmmed/Desktop/projects/ERE`  
**Task:** Milestone 2 Corrective Action — Duplicated Text & Double Content Resolution  
**Date:** November 7, 2026  
**Status:** **PASS**

---

## A. Root Cause Analysis

An exhaustive audit of [`resources/views/welcome.blade.php`](../../resources/views/welcome.blade.php), [`resources/views/layouts/app.blade.php`](../../resources/views/layouts/app.blade.php), [`resources/views/components/ere/button.blade.php`](../../resources/views/components/ere/button.blade.php), [`resources/css/app.css`](../../resources/css/app.css), language files, and the PostgreSQL database identified **two distinct root causes** responsible for the duplicated text:

### 1. Rolling Button Text Stacking (`.ere-btn-roll`)
In `resources/views/components/ere/button.blade.php`, all buttons with `rolling: true` (the default) output a dual-label structure intended for the Urbano signature vertical roll micro-interaction:
```html
<span class="ere-btn-roll">
    <span class="ere-btn-roll-inner">
        <span class="ere-btn-label">{{ $slot }}</span>
        <span class="ere-btn-label" aria-hidden="true">{{ $slot }}</span>
    </span>
</span>
```
In `resources/css/app.css`, `.ere-btn-roll` was configured with `overflow: hidden` and `display: inline-flex; align-items: center; justify-content: center;`, but **without an explicit line-height and height constraint**.

This produced two critical defects:
1. **Unconstrained Height / Flex Expansion**: Because `.ere-btn-roll` had `height: auto`, the container expanded to the sum of both label heights (e.g. 40px instead of 20px). `overflow: hidden` did not hide the second label; both labels were 100% visible stacked on top of one another.
2. **Flex Vertical Centering Offset**: When `.ere-btn-roll` had `align-items: center`, the browser vertically centered the dual-height inner container inside the button box. The dividing seam between label 0 and label 1 fell dead center in the container, visually cutting and displaying both text strings simultaneously across all 7 button groups (14 button occurrences) on the homepage.

### 2. Double Plus Symbol on Navbar "Post Property" CTA
In `resources/views/layouts/app.blade.php`:
```html
<a href="{{ url('/listings/create') }}" class="...">
    <span>+</span>
    <span>{{ __('app.nav.post_property') }}</span>
</a>
```
Meanwhile:
- In `lang/en/app.php`: `'post_property' => '+ Post Property'`
- In `lang/am/app.php`: `'post_property' => '+ ንብረት ይለጥፉ'`
- In `lang/om/app.php`: `'post_property' => '+ Qabeenya Maxxansaa'`
- In the PostgreSQL `system_translations` database table (loaded by `DatabaseTranslationLoader`), the stored values were also `'+ Post Property'`, `'+ ንብረት ይለጥፉ'`, and `'+ Qabeenya Maxxansaa'`.

Because both the Blade template hardcoded `<span>+</span>` as an icon element AND the translation source strings contained `+ `, the rendered output visibly displayed `+ + Post Property` (and `+ + ንብረት ይለጥፉ` in Amharic).

---

## B. Files Changed

1. **`resources/css/app.css`**:
   - Updated `.ere-btn-roll` to `display: inline-block; vertical-align: middle; height: 1.4em; line-height: 1.4em; overflow: hidden;`.
   - Updated `.ere-btn-roll-inner` to `display: flex; flex-direction: column; transition: transform 0.3s cubic-bezier(0.25, 1, 0.5, 1); will-change: transform;`.
   - Updated `.ere-btn-label` to `display: inline-flex; align-items: center; justify-content: center; height: 1.4em; line-height: 1.4em; white-space: nowrap;`.
   - Added hover/focus selectors on parent `button`, `a`, and `.ere-btn-roll` to trigger `transform: translateY(-50%)`.
   - Guaranteed full clipping of the second label below the container at rest, and smooth transition on interaction.
2. **`lang/en/app.php`**:
   - Changed `'post_property' => '+ Post Property'` to `'post_property' => 'Post Property'`.
3. **`lang/am/app.php`**:
   - Changed `'post_property' => '+ ንብረት ይለጥፉ'` to `'post_property' => 'ንብረት ይለጥፉ'`.
4. **`lang/om/app.php`**:
   - Changed `'post_property' => '+ Qabeenya Maxxansaa'` to `'post_property' => 'Qabeenya Maxxansaa'`.
5. **Database `system_translations` Table & Cache**:
   - Updated `nav.post_property` values in PostgreSQL to `'Post Property'` (EN), `'ንብረት ይለጥፉ'` (AM), and `'Qabeenya Maxxansaa'` (OM).
   - Flushed the system translation cache (`Cache::flush()`).
6. **Compiled Assets**:
   - Rebuilt frontend bundle with `npm run build` (Vite v8.3.5).
   - Cleared and recompiled Blade view cache with `php artisan view:clear`.

---

## C. Fixes Applied

### Mathematical Alignment of the Rolling Button Micro-Interaction
```css
/* Signature Rolling Text Micro-Interaction */
.ere-btn-roll {
    position: relative;
    overflow: hidden;
    display: inline-block;
    vertical-align: middle;
    height: 1.4em;
    line-height: 1.4em;
}

.ere-btn-roll .ere-btn-roll-inner {
    display: flex;
    flex-direction: column;
    transition: transform 0.3s cubic-bezier(0.25, 1, 0.5, 1);
    will-change: transform;
}

button:hover .ere-btn-roll .ere-btn-roll-inner,
button:focus-visible .ere-btn-roll .ere-btn-roll-inner,
a:hover .ere-btn-roll .ere-btn-roll-inner,
a:focus-visible .ere-btn-roll .ere-btn-roll-inner,
.ere-btn-roll:hover .ere-btn-roll-inner,
.ere-btn-roll:focus-visible .ere-btn-roll-inner {
    transform: translateY(-50%);
}

.ere-btn-roll .ere-btn-label {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 1.4em;
    line-height: 1.4em;
    white-space: nowrap;
}

@media (prefers-reduced-motion: reduce) {
    .ere-btn-roll .ere-btn-roll-inner {
        transition: none !important;
        transform: none !important;
    }
    .ere-btn-roll .ere-btn-roll-inner > span[aria-hidden="true"] {
        display: none !important;
    }
}
```

### Verification Coordinates Before vs. After Fix

| Element | State | `btnRect` Top/Bottom | `label0` Top/Bottom | `label1` Top/Bottom | Result |
|---|---|---|---|---|---|
| **Before Fix** | Rest | `630.9px - 670.1px` | `630.9px - 650.5px` | `650.5px - 670.1px` | **FAIL: Both labels visible (40px height)** |
| **After Fix** | Rest | `640.7px - 660.3px` | `640.7px - 660.3px` | `660.3px - 679.9px` | **PASS: label0 100% visible, label1 100% clipped** |
| **After Fix** | Hover | `640.7px - 660.3px` | `621.1px - 640.7px` | `640.7px - 660.3px` | **PASS: label0 100% clipped above, label1 100% visible** |

---

## D. Verification Results

### 1. Test Suite Execution
- `tests/Feature/EreDesignSystemComponentsTest.php`: **10 Passed**
- `tests/Feature/PublicHomepageRedesignTest.php`: **10 Passed**
- Combined Design & Homepage Assertions: **20 tests, 135 assertions (0 failures)**
- Critical Regression Suites:
  - `CompanyPolicyEndpointEnforcementTest.php`: **18 Passed (39 assertions)**
  - `PostGisSpatialIntegrationTest.php`: **10 Passed (43 assertions)**
  - `PostgresPaymentConcurrencyTest.php`: **8 Passed (14 assertions)**
  - `ExampleTest.php`: **1 Passed (2 assertions)**
  - Combined Regression: **37 tests, 98 assertions (0 failures)**

### 2. Multi-Viewport Visual Verification
- **Desktop (1440x900)**: Single crisp text on all buttons and navbar (`+ Post Property`).
- **Tablet (768x1024)**: Responsive filter capsule and cards rendered cleanly with single labels.
- **Mobile (390x844)**: No text overflow, single-line button labels, clean mobile navbar toggle.

### 3. Trilingual Verification
- **English (`?lang=en`)**: Single text rendered across all 10 homepage sections.
- **Amharic (`?lang=am`)**: Ge'ez script typography rendered without vertical clipping or duplication ("ንብረቶችን ፈልግ", "+ ንብረት ይለጥፉ").
- **Afaan Oromoo (`?lang=om`)**: Extended Latin diacritics and compound phrases cleanly constrained.

### 4. Screenshot Evidence
All before-and-after verification screenshots are stored in `docs/reports/screenshots/milestone-2-homepage/`:
- Desktop Viewport: `ere-homepage-fixed-desktop-1440.png`
- Full Page Desktop: `ere-homepage-fixed-desktop-full.png`
- Tablet Viewport: `ere-homepage-fixed-tablet-768.png`
- Mobile Viewport: `ere-homepage-fixed-mobile-390.png`
- Amharic Locale: `ere-homepage-fixed-amharic-1440.png`
- Afaan Oromoo Locale: `ere-homepage-fixed-oromo-1440.png`

---

## E. Remaining Issues

None. Every piece of content on the public marketplace homepage renders exactly once across all supported locales, viewports, and interaction states.

---

## F. Milestone 2 Status

**PASS**  
Milestone 2 (Public Marketplace Homepage Redesign) is verified, fully functional, and ready for Milestone 3.

