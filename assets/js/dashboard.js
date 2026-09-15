(function($){
  'use strict';
  const body=document.body;

      $('.dash-menu-btn').on('click',function(){ $('.dash-sidebar').toggleClass('open'); });
      $('.dash-sidebar a').on('click',function(){ if(window.innerWidth<993) $('.dash-sidebar').removeClass('open'); });
      $('.dash-top-btn[data-action="theme"]').on('click',function(){ body.classList.toggle('dashboard-soft'); localStorage.setItem('veyra-soft-theme',body.classList.contains('dashboard-soft')?'1':'0'); });
      if(localStorage.getItem('veyra-soft-theme')==='1') body.classList.add('dashboard-soft');
      $('.dash-top-btn[data-action="refresh"]').on('click',function(){ location.reload(); });
      $('.dash-top-btn[data-action="command"]').on('click',function(){ $('.command-palette').addClass('open').find('input').trigger('focus'); });
      $('.command-palette').on('click',function(e){ if(e.target===this) $(this).removeClass('open'); });
      $(document).on('keydown',function(e){ if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();$('.command-palette').addClass('open').find('input').trigger('focus');} if(e.key==='Escape')$('.command-palette').removeClass('open'); });
      $('#commandSearch').on('input',function(){const q=$(this).val().toLowerCase();$('.command-item').each(function(){$(this).toggle($(this).text().toLowerCase().includes(q));});});
      $('.dash-search input').on('input',function(){const q=$(this).val().toLowerCase();$('.data-table tbody tr').each(function(){$(this).toggle($(this).text().toLowerCase().includes(q));});});
      $('.copy-order').on('click',function(){navigator.clipboard?.writeText($(this).data('order'));$(this).text('Copied');setTimeout(()=>$(this).text('Copy'),1200);});
      $('.js-export-table').on('click',function(){const table=document.querySelector($(this).data('target'));if(!table)return;const rows=[...table.querySelectorAll('tr')].map(r=>[...r.children].map(c=>'"'+c.innerText.replace(/"/g,'""').replace(/\n/g,' ')+'"').join(','));const blob=new Blob([rows.join('\n')],{type:'text/csv;charset=utf-8'});const a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download='veyra-export.csv';a.click();URL.revokeObjectURL(a.href);});
      $('.chart-bar').each(function(){const h=$(this).data('height');$(this).css('height','4px');setTimeout(()=>$(this).css('height',h+'%'),150);});
      $('.count-up').each(function(){const el=$(this),target=parseFloat(el.data('value'))||0;let start=0,dur=850,startTime=null;function step(t){if(!startTime)startTime=t;const p=Math.min((t-startTime)/dur,1);start=target*(1-Math.pow(1-p,3));el.text(target%1?start.toFixed(1):Math.floor(start).toLocaleString());if(p<1)requestAnimationFrame(step);}requestAnimationFrame(step);});
      $('.quick-action[data-toast]').on('click',function(e){if($(this).attr('href')==='#'){e.preventDefault();showToast($(this).data('toast'));}});
      window.showToast=function(msg){let t=$('#veyraToast');if(!t.length){$('body').append('<div id="veyraToast" class="position-fixed bottom-0 end-0 m-4 p-3 rounded-4" style="z-index:5000;background:rgba(15,13,18,.94);border:1px solid rgba(217,182,90,.3);box-shadow:0 20px 50px rgba(0,0,0,.5);color:#fff;backdrop-filter:blur(18px)"></div>');t=$('#veyraToast');}t.text(msg).stop(true,true).fadeIn(180).delay(1800).fadeOut(300);};
  })
(jQuery);
