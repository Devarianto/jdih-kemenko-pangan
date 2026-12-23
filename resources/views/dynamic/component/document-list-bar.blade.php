<div class="listing-rules">
  @forelse($documents as $document)
    @php
      $itemThumb = !empty($document->thumbnail)
          ? media::initial($document->thumbnail)->url
          : asset('assets/source/images/icon-dokumen/doc-yellow.png');
      $itemAlt = !empty($document->thumbnail)
          ? media::initial($document->thumbnail)->alt
          : $document->translated('title');
      $itemCategory = $defaultCategory
          ?? optional($document->master_document)->label
          ?? optional($document->document_type)->label
          ?? 'Dokumen Hukum';
      $itemUrl = $document->permalink_document
          ? url($document->permalink_document)
          : '#';
    @endphp
    <div class="listing-rules__item">
      <figure><img src="{{ $itemThumb }}" alt="{{ $itemAlt }}"></figure>
      <figcaption>
        <div class="wrap-flex">
          <div class="text">
            <span class="category">{{ $itemCategory }}</span>
            <p>{{ $document->translated('title') }}</p>
            @if(!empty($document->clean_intro))
              <small>{{ \Illuminate\Support\Str::limit($document->clean_intro, 240) }}</small>
            @endif
          </div>
          <a href="{{ $itemUrl }}" class="button button-outline">{{ lang::translate('document.read-more') }}</a>
        </div>
        <div class="bottom">
          <div class="bottom__left">
            <small class="visited">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
                <path d="M8 3.5C4.967 3.5 2.399 5.388 1.5 8C2.399 10.612 4.967 12.5 8 12.5C11.033 12.5 13.601 10.612 14.5 8C13.601 5.388 11.033 3.5 8 3.5Z" stroke="#999999" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M8 10.5C9.38071 10.5 10.5 9.38071 10.5 8C10.5 6.61929 9.38071 5.5 8 5.5C6.61929 5.5 5.5 6.61929 5.5 8C5.5 9.38071 6.61929 10.5 8 10.5Z" stroke="#999999" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
              {{ lang::translate('document.count.view', ['count' => $document->view_count]) }}
            </small>
            @if (!is_null($document->pdf))
            <small class="downloaded">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
                <path fill-rule="evenodd" clip-rule="evenodd" d="M14.6663 10.6663V13.333C14.6663 14.0694 14.0694 14.6663 13.333 14.6663H2.66634C1.92996 14.6663 1.33301 14.0694 1.33301 13.333V10.6663H2.66634V13.333H13.333V10.6663H14.6663ZM8.66634 8.3902L10.8616 6.19494L11.8044 7.13775L7.99967 10.9425L4.19494 7.13775L5.13775 6.19494L7.33301 8.3902V1.33301H8.66634V8.3902Z" fill="#999999"/>
              </svg>
              {{ lang::translate('document.count.pdf', ['count' => $document->download_pdf_count]) }}
            </small>
            @endif
          </div>
          @if (!is_null($document->pdf))
          <div class="bottom__right">
            <a href="{{ route('document.download', ['type' => 'pdf', 'id' => $document->id]) }}?token={{ Str::random(15) }}" class="button button-outline button-icon" target="__BLANK">
              {{ lang::translate('document.download.pdf') }}
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
                <path fill-rule="evenodd" clip-rule="evenodd" d="M14.6663 10.6663V13.333C14.6663 14.0694 14.0694 14.6663 13.333 14.6663H2.66634C1.92996 14.6663 1.33301 14.0694 1.33301 13.333V10.6663H2.66634V13.333H13.333V10.6663H14.6663ZM8.66634 8.3902L10.8616 6.19494L11.8044 7.13775L7.99967 10.9425L4.19494 7.13775L5.13775 6.19494L7.33301 8.3902V1.33301H8.66634V8.3902Z" fill="#2063D2"/>
              </svg>
            </a>
          </div>
          @endif
        </div>
      </figcaption>
    </div>
  @empty
    <h4 style="text-align: center; margin: 0 auto; font-weight:300;">{{ lang::translate('global.search-not-found') }}</h4>
  @endforelse
</div>
