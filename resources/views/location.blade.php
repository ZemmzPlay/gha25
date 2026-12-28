@extends('master')

@section('title', 'Location' . (isset($configuration) && isset($configuration->website_title) ? ' - ' .
  $configuration->website_title : ' - 4TH GHA - SCAI SHOCK MIDDLE EAST - KUWAIT'))
@section('style')
  <link rel="stylesheet" href="{{ asset('css/location.css') }}" />
  <link rel="stylesheet" href="{{ asset('css/all.css') }}" />
@endsection

@section('content')

  <div id="location" class="location home-section animate slow-mo even fadeIn no-padding-bottom no-padding-top"
    data-anim-type="fadeIn" data-anim-delay="200">
    <div class="container">
      <!-- Hero Section -->
      <div class="location-hero animate-fade-in">
        <h1 class="main-title">Location of the Meeting</h1>
        <h2 class="second-title">KOC Ahmed Al Jaber Oil & Gas Exhibition</h2>
      </div>

      <!-- Location Info Cards -->
      <div class="location-info animate-fade-in">
        <div class="info-card">
          <div class="info-card-icon">
            <i class="fa-solid fa-map-marker-alt"></i>
          </div>
          <h4>Address</h4>
          <p>KOC Ahmed Al Jaber Oil & Gas Exhibition <br>Ahmadi, Kuwait</p>
        </div>

        {{-- <div class="info-card">
          <div class="info-card-icon">
            <i class="fa-solid fa-phone"></i>
          </div>
          <h4>Contact</h4>
          <p>+965 2225 5555</p>
        </div> --}}

        {{-- <div class="info-card">
          <div class="info-card-icon">
            <i class="fa-solid fa-clock"></i>
          </div>
          <h4>Check-in</h4>
          <p>Available 24/7</p>
        </div> --}}
      </div>

      <div class="note">
        <p>
          <strong>Note:</strong> Guest accommodation is not provided for this event. Please be aware that the Convention Center is a separate facility with no direct
          access to the beach.
        </p>
      </div>

      <!-- Map Section -->
      <div class="map-container animate-fade-in">
        <!-- <div class="map-header">
                  <h3><i class="fa-solid fa-location-dot"></i> Interactive Map</h3>
              </div> -->
        <div class="map-wrapper">
          <div class="map">
            <i class="fa-solid fa-spinner fa-spin fa-4x"></i>
            <iframe
              src="https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d1577.4806026493522!2d48.0757102!3d29.0954761!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3fcfa7f734a6f1c1%3A0x533e74f7890ca42c!2sKOC%20Ahmed%20Al%20Jaber%20Oil%20%26%20Gas%20Exhibition!5e1!3m2!1sen!2slb!4v1797246245118!5m2!1sen!2slb"
              class="map-embed" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">
            </iframe>
          </div>
        </div>
        <div class="map-actions">
          <a href="https://maps.app.goo.gl/tikBeRtdgMyau32U8" class="btn-direction" target="_blank">
            <i class="fa-solid fa-directions"></i>
            Get Directions
          </a>
          <a href="https://www.google.com/maps/search/The+Regency+Hotel+Kuwait" class="btn-secondary" target="_blank">
            <i class="fa-solid fa-external-link-alt"></i>
            View on Google Maps
          </a>
        </div>
      </div>

      <!-- Additional Information -->
      <!-- <div class="additional-info animate-fade-in">
              <h3>Hotel Information</h3>
              <div class="info-grid">
                  <div class="info-item">
                      <i class="fa-solid fa-wifi"></i>
                      <span>Free WiFi Available</span>
                  </div>
                  <div class="info-item">
                      <i class="fa-solid fa-car"></i>
                      <span>Valet Parking</span>
                  </div>
                  <div class="info-item">
                      <i class="fa-solid fa-utensils"></i>
                      <span>Restaurant & Bar</span>
                  </div>
                  <div class="info-item">
                      <i class="fa-solid fa-dumbbell"></i>
                      <span>Fitness Center</span>
                  </div>
                  <div class="info-item">
                      <i class="fa-solid fa-swimming-pool"></i>
                      <span>Swimming Pool</span>
                  </div>
                  <div class="info-item">
                      <i class="fa-solid fa-concierge-bell"></i>
                      <span>24/7 Concierge</span>
                  </div>
              </div>
          </div> -->
    </div>
  </div>
@section('scripts')
  <script type="text/javascript" src="{{ asset('js/all.js') }}"></script>
@endsection
@stop
