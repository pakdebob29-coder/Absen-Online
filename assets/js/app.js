(function(){
  function q(s,c){return(c||document).querySelector(s)}
  function qa(s,c){return Array.prototype.slice.call((c||document).querySelectorAll(s))}
  window.SinuAbsensi={
    locked:function(title,msg){var m=q('#lockedModal');if(!m){alert(msg||'Fitur terkunci.');return}q('[data-modal-title]',m).textContent=title||'Fitur Terkunci';q('[data-modal-msg]',m).textContent=msg||'Fitur ini dikunci oleh pengelola.';m.style.display='flex'},
    close:function(){var m=q('#lockedModal');if(m){m.style.display='none'}},
    sidebar:function(open){var s=q('#adminSidebar');if(!s)return;if(open){s.classList.add('open')}else{s.classList.remove('open')}},
    menu:function(open){var m=q('#quickMenu');if(!m)return;if(open){m.classList.add('open');m.setAttribute('aria-hidden','false')}else{m.classList.remove('open');m.setAttribute('aria-hidden','true')}}
  };
  document.addEventListener('click',function(e){
    var a=e.target.closest('[data-lock]');if(a){e.preventDefault();window.SinuAbsensi.locked(a.getAttribute('data-title'),a.getAttribute('data-msg'))}
    var c=e.target.closest('[data-close-modal]');if(c){window.SinuAbsensi.close()}
    var o=e.target.closest('[data-open-sidebar]');if(o){window.SinuAbsensi.sidebar(true)}
    var x=e.target.closest('[data-close-sidebar]');if(x){window.SinuAbsensi.sidebar(false)}
    var mo=e.target.closest('[data-open-menu]');if(mo){e.preventDefault();window.SinuAbsensi.menu(true)}
    var mx=e.target.closest('[data-close-menu]');if(mx){e.preventDefault();window.SinuAbsensi.menu(false)}
  });
  document.addEventListener('keydown',function(e){if(e.key==='Escape'){window.SinuAbsensi.close();window.SinuAbsensi.sidebar(false);window.SinuAbsensi.menu(false)}});
  qa('[data-confirm]').forEach(function(el){el.addEventListener('click',function(ev){if(!confirm(el.getAttribute('data-confirm'))){ev.preventDefault()}})});

  var mapEl=q('#liveMap');
  if(mapEl && window.L){
    var lat=parseFloat(mapEl.getAttribute('data-lat')||'-6.2297465');
    var lng=parseFloat(mapEl.getAttribute('data-lng')||'106.829518');
    var zoom=parseInt(mapEl.getAttribute('data-zoom')||'12',10);
    if(window.innerWidth<=520){zoom=14}
    var map=L.map(mapEl,{zoomControl:true,scrollWheelZoom:false,tap:false,dragging:false,touchZoom:false,doubleClickZoom:false,boxZoom:false,keyboard:false}).setView([lat,lng],zoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; OpenStreetMap'}).addTo(map);
    L.circle([lat,lng],{radius:260,color:'#1f8cff',fillColor:'#1f8cff',fillOpacity:0.16,weight:2,interactive:false}).addTo(map);
    L.marker([lat,lng],{interactive:false}).addTo(map);
    if(map.dragging){map.dragging.disable()}
    if(map.touchZoom){map.touchZoom.disable()}
    if(map.scrollWheelZoom){map.scrollWheelZoom.disable()}
    if(map.doubleClickZoom){map.doubleClickZoom.disable()}
    if(map.boxZoom){map.boxZoom.disable()}
    if(map.keyboard){map.keyboard.disable()}
    setTimeout(function(){map.invalidateSize();map.setView([lat,lng],zoom)},250);
    setTimeout(function(){map.invalidateSize();map.setView([lat,lng],zoom)},900);
  }else if(mapEl){
    mapEl.innerHTML='<img src="assets/img/ref_map.png" alt="Peta Jakarta" style="width:100%;height:100%;object-fit:cover">';
  }
})();

/* Kamera aktif saat tombol diklik, durasi 5 menit, lalu mati otomatis. */
(function(){
  function q(s,c){return(c||document).querySelector(s)}
  var video=q('#faceCamera');
  var box=q('[data-camera-box]');
  if(!video || !box){return}
  var cover=q('[data-camera-cover]');
  var note=q('[data-camera-note]');
  var time=q('[data-camera-time]');
  var startBtn=q('[data-start-camera]');
  var stream=null;
  var timer=null;
  var left=300;
  var constraintsIndex=0;
  var constraintsList=[
    {video:{facingMode:{ideal:'user'},width:{ideal:640},height:{ideal:480}},audio:false},
    {video:{facingMode:'user'},audio:false},
    {video:true,audio:false}
  ];
  function setText(el,txt){if(el){el.textContent=txt}}
  function format(sec){var m=Math.floor(sec/60);var s=sec%60;return (m<10?'0':'')+m+':'+(s<10?'0':'')+s}
  function localHost(){return location.hostname==='localhost'||location.hostname==='127.0.0.1'||location.hostname==='[::1]'}
  function getMedia(constraints){
    if(navigator.mediaDevices && navigator.mediaDevices.getUserMedia){return navigator.mediaDevices.getUserMedia(constraints)}
    var legacy=navigator.getUserMedia||navigator.webkitGetUserMedia||navigator.mozGetUserMedia||navigator.msGetUserMedia;
    if(!legacy){return Promise.reject(new Error('unsupported'))}
    return new Promise(function(resolve,reject){legacy.call(navigator,constraints,resolve,reject)})
  }
  function stopCamera(reason){
    if(timer){clearInterval(timer);timer=null}
    if(stream){var tracks=stream.getTracks();for(var i=0;i<tracks.length;i++){tracks[i].stop()}stream=null}
    try{video.pause()}catch(e){}
    video.srcObject=null;
    box.classList.remove('camera-on');
    box.classList.add('camera-off');
    setText(cover, reason || 'Kamera mati');
    setText(note, 'Modul kamera masih dikunci');
    setText(time, 'Durasi kamera habis: 00:00');
    if(startBtn){startBtn.style.display='inline-flex';startBtn.disabled=false;startBtn.textContent='Nyalakan Lagi'}
  }
  function tick(){left--;if(left<=0){stopCamera('Kamera otomatis mati');return}setText(time,'Sisa kamera: '+format(left))}
  function tryOpen(){
    getMedia(constraintsList[constraintsIndex]).then(function(s){
      stream=s;
      video.muted=true;
      video.setAttribute('muted','muted');
      video.setAttribute('playsinline','playsinline');
      video.srcObject=s;
      var playPromise=video.play();
      if(playPromise && playPromise.catch){playPromise.catch(function(){})}
      left=300;
      box.classList.add('camera-on');
      box.classList.remove('camera-off');
      setText(cover,'');
      setText(note,'Modul kamera masih dikunci');
      setText(time,'Sisa kamera: '+format(left));
      if(startBtn){startBtn.style.display='none';startBtn.disabled=false}
      if(timer){clearInterval(timer)}
      timer=setInterval(tick,1000);
    }).catch(function(err){
      constraintsIndex++;
      if(constraintsIndex<constraintsList.length){tryOpen();return}
      box.classList.remove('camera-on');
      box.classList.add('camera-off');
      setText(cover,'Izinkan Kamera');
      setText(note,'Modul kamera masih dikunci');
      if(!window.isSecureContext && !localHost()){
        setText(time,'Kamera wajib HTTPS atau localhost');
      }else if(err && (err.name==='NotAllowedError'||err.name==='PermissionDeniedError')){
        setText(time,'Izin kamera ditolak browser');
      }else if(err && (err.name==='NotFoundError'||err.name==='DevicesNotFoundError')){
        setText(time,'Kamera perangkat tidak ditemukan');
      }else{
        setText(time,'Klik izinkan kamera di browser');
      }
      if(startBtn){startBtn.style.display='inline-flex';startBtn.disabled=false;startBtn.textContent='Coba Kamera'}
    });
  }
  function startCamera(){
    if(stream){stopCamera('Kamera dimulai ulang')}
    constraintsIndex=0;
    if(startBtn){startBtn.disabled=true;startBtn.textContent='Membuka...'}
    setText(cover,'Meminta izin kamera...');
    setText(note,'Modul kamera masih dikunci');
    setText(time,'Menunggu izin browser');
    if(!navigator.mediaDevices && !(navigator.getUserMedia||navigator.webkitGetUserMedia||navigator.mozGetUserMedia||navigator.msGetUserMedia)){
      box.classList.add('camera-off');
      setText(cover,'Kamera tidak didukung');
      setText(time,'Gunakan Chrome/Safari terbaru');
      if(startBtn){startBtn.style.display='inline-flex';startBtn.disabled=false;startBtn.textContent='Coba Kamera'}
      return;
    }
    tryOpen();
  }
  if(startBtn){startBtn.addEventListener('click',function(e){e.preventDefault();startCamera()})}
  setText(cover,'Klik Buka Kamera');
  setText(note,'Modul kamera masih dikunci');
  setText(time,'Kamera aktif 5 menit setelah izin diberikan');
  document.addEventListener('visibilitychange',function(){if(document.hidden && stream){stopCamera('Kamera dijeda')}});
  window.addEventListener('beforeunload',function(){if(stream){stopCamera('')}});
})();
