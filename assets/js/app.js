(function(){
  'use strict';
  const body=document.body;
  if(!body) return;
  // progress + top button
  const progress=document.createElement('div');progress.className='veyra-progress';body.appendChild(progress);
  const top=document.createElement('button');top.className='veyra-top';top.type='button';top.setAttribute('aria-label','Back to top');top.innerHTML='↑';body.appendChild(top);
  const update=()=>{const h=document.documentElement.scrollHeight-innerHeight;progress.style.width=(h>0?(scrollY/h)*100:0)+'%';top.classList.toggle('show',scrollY>500)};
  addEventListener('scroll',update,{passive:true});update();top.onclick=()=>scrollTo({top:0,behavior:'smooth'});
  // reveal + tilt
  const observer=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('is-visible');observer.unobserve(e.target)}}),{threshold:.08});
  document.querySelectorAll('.card,.kpi-card,.hero-banner .container,.section-heading').forEach((el,i)=>{el.style.setProperty('--delay',(i%8)*45+'ms');el.classList.add('veyra-reveal');observer.observe(el)});
  document.querySelectorAll('.card').forEach(card=>{card.addEventListener('pointermove',e=>{if(innerWidth<992)return;const r=card.getBoundingClientRect(),x=(e.clientX-r.left)/r.width-.5,y=(e.clientY-r.top)/r.height-.5;card.style.transform=`perspective(900px) rotateX(${(-y*3).toFixed(2)}deg) rotateY(${(x*3).toFixed(2)}deg) translateY(-6px)`});card.addEventListener('pointerleave',()=>card.style.transform='')});
  // ripple
  document.addEventListener('click',e=>{const b=e.target.closest('.btn');if(!b)return;const r=b.getBoundingClientRect(),s=document.createElement('span');s.className='veyra-ripple';s.style.left=(e.clientX-r.left)+'px';s.style.top=(e.clientY-r.top)+'px';b.appendChild(s);setTimeout(()=>s.remove(),650)});
  // product search enhancement on shop pages
  const search=document.querySelector('[data-product-search]'); if(search){search.addEventListener('input',()=>{const q=search.value.toLowerCase();document.querySelectorAll('[data-product-card]').forEach(c=>c.style.display=c.innerText.toLowerCase().includes(q)?'':'none')})}

})();
