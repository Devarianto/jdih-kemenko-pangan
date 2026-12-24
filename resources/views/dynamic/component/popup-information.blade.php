@php
  $popupTitle = trim((string) $popup->translated('title'));
  $popupDesc = trim((string) $popup->translated('description'));
  $cta = $popup->widget('cta', false);
  $hasPopupCaption = ($popupTitle !== '' || $popupDesc !== '' || $cta);
@endphp

<style>
  #popup-home .wrap-popup {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    position: fixed !important;
    inset: 0 !important;
    width: 100% !important;
    height: 100% !important;
    padding: 16px !important;
    box-sizing: border-box !important;
  }
  #popup-home .wrap-popup__main {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 100% !important;
    height: 100% !important;
    position: relative !important;
  }
  #popup-home .popup__overlay {
    position: fixed !important;
    inset: 0 !important;
    z-index: 1 !important;
  }
  #popup-home .popup__box {
    position: relative !important;
    z-index: 5 !important;
    width: auto !important;
    max-width: min(560px, 92vw) !important;
    max-height: 90vh !important;
    max-height: 90dvh !important;
    margin: 0 !important;
    padding: 0 !important;
    border-radius: 14px !important;
    overflow: hidden !important;
    background: #ffffff !important;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35) !important;
    display: flex !important;
    flex-direction: column !important;
    transform: none !important;
    top: auto !important;
    left: auto !important;
  }
  #popup-home .popup__close.jdih-popup-close {
    position: absolute !important;
    top: 10px !important;
    right: 10px !important;
    z-index: 20 !important;
    width: 34px !important;
    height: 34px !important;
    border-radius: 50% !important;
    border: 1.5px solid rgba(255, 255, 255, 0.9) !important;
    background: rgba(15, 23, 42, 0.78) !important;
    color: #ffffff !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    cursor: pointer !important;
    padding: 0 !important;
    line-height: 1 !important;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25) !important;
    transition: background-color 0.15s ease, transform 0.15s ease !important;
    backdrop-filter: blur(4px);
    -webkit-backdrop-filter: blur(4px);
  }
  #popup-home .popup__close.jdih-popup-close:hover {
    background: rgba(15, 23, 42, 0.95) !important;
    transform: scale(1.06) !important;
  }
  #popup-home .popup__close.jdih-popup-close svg {
    width: 18px !important;
    height: 18px !important;
    display: block !important;
  }
  #popup-home .popup__content.home-popup {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    padding: 0 !important;
    margin: 0 !important;
    max-height: 90vh !important;
    max-height: 90dvh !important;
    overflow: hidden !important;
    width: 100% !important;
  }
  #popup-home .home-popup figure {
    margin: 0 !important;
    padding: 0 !important;
    width: 100% !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    background: #ffffff !important;
    flex: 1 1 auto !important;
    min-height: 0 !important;
    overflow: hidden !important;
  }
  #popup-home .home-popup figure img {
    display: block !important;
    width: auto !important;
    height: auto !important;
    max-width: min(560px, 92vw) !important;
    max-height: 88vh !important;
    max-height: 88dvh !important;
    object-fit: contain !important;
    margin: 0 auto !important;
  }
  #popup-home .home-popup.has-caption figure img {
    max-height: 68vh !important;
    max-height: 68dvh !important;
  }
  #popup-home .home-popup figcaption.content-pages {
    width: 100% !important;
    padding: 14px 18px 16px !important;
    text-align: center !important;
    box-sizing: border-box !important;
    flex: 0 0 auto !important;
    background: #ffffff !important;
  }
  #popup-home .home-popup figcaption.content-pages h4 {
    margin: 0 0 6px !important;
    font-size: 16px !important;
    line-height: 1.35 !important;
    font-weight: 700 !important;
    color: #0f172a !important;
  }
  #popup-home .home-popup figcaption.content-pages p {
    margin: 0 0 12px !important;
    font-size: 13.5px !important;
    line-height: 1.5 !important;
    color: #475569 !important;
  }
  #popup-home .home-popup figcaption.content-pages p:last-child {
    margin-bottom: 0 !important;
  }
  #popup-home .home-popup figcaption.content-pages .button {
    padding: 8px 20px !important;
    font-size: 13.5px !important;
  }
  [data-theme="dark"] #popup-home .popup__box,
  [data-theme="dark"] #popup-home .home-popup figcaption.content-pages {
    background: #1e293b !important;
  }
  [data-theme="dark"] #popup-home .home-popup figcaption.content-pages h4 {
    color: #f8fafc !important;
  }
  [data-theme="dark"] #popup-home .home-popup figcaption.content-pages p {
    color: #cbd5e1 !important;
  }
  @media (max-width: 640px) {
    #popup-home .wrap-popup {
      padding: 14px !important;
    }
    #popup-home .popup__box {
      max-width: 92vw !important;
      max-height: 86vh !important;
      max-height: 86dvh !important;
      border-radius: 12px !important;
    }
    #popup-home .home-popup figure img {
      max-width: 92vw !important;
      max-height: 84vh !important;
      max-height: 84dvh !important;
    }
    #popup-home .home-popup.has-caption figure img {
      max-height: 60vh !important;
      max-height: 60dvh !important;
    }
    #popup-home .popup__close.jdih-popup-close {
      top: 8px !important;
      right: 8px !important;
      width: 32px !important;
      height: 32px !important;
    }
    #popup-home .home-popup figcaption.content-pages {
      padding: 12px 14px 14px !important;
    }
    #popup-home .home-popup figcaption.content-pages h4 {
      font-size: 14.5px !important;
    }
    #popup-home .home-popup figcaption.content-pages p {
      font-size: 12.5px !important;
    }
  }
</style>

<div class="popup scroll-out" id="popup-home" role="dialog" aria-modal="true" aria-label="{{ $popupTitle !== '' ? $popupTitle : 'Informasi' }}">
  <div class="wrap-popup">
    <div class="wrap-popup__main">
      <div class="popup__overlay"></div>
      <div class="popup__box">
        <button type="button" class="popup__close jdih-popup-close" aria-label="Tutup popup" title="Tutup">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
        <div class="popup__content home-popup {{ $hasPopupCaption ? 'has-caption' : '' }}">
          <figure>
            <img src="{{ media::url($popup->image) }}" decoding="async" alt="{{ media::initial($popup->image)->alt ?: ($popupTitle !== '' ? $popupTitle : 'Informasi JDIH Kemenko Pangan') }}">
          </figure>
          @if($hasPopupCaption)
          <figcaption class="content-pages">
            @if($popupTitle !== '')
            <h4>{{ $popupTitle }}</h4>
            @endif
            @if($popupDesc !== '')
            <p>{{ $popupDesc }}</p>
            @endif
            @if($cta)
            <a href="{{ url($cta->translated('url')) }}" target="{{ $cta->target }}" class="button button-outline">
              <span>{{ $cta->translated('label') }}</span>
              <div class="wave"></div>
            </a>
            @endif
          </figcaption>
          @endif
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && typeof window.closePopup === 'function') {
      var el = document.getElementById('popup-home');
      if (el && el.classList.contains('popup__show')) {
        window.closePopup('#popup-home');
      }
    }
  });
</script>