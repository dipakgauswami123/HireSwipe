/**
 * HireSwipe — Enhanced Interactive Swipe Card Deck
 * Supports:
 *  - Smooth mouse drag & mobile touch swipe (right = Accept, left = Decline)
 *  - Stacked next-card preview that rises forward while dragging
 *  - Velocity flick detection + distance threshold
 *  - Live green/red glow & ACCEPT/DECLINE stamp scaling
 *  - Round X / Heart buttons + Keyboard ArrowLeft / ArrowRight
 */
window.initSwipeDeck = function (options) {
  const deck = document.getElementById(options.deckId || 'swipeDeck');
  const actionsBar = document.getElementById(options.actionsId || 'swipeActions');
  const emptyBox = document.getElementById(options.emptyId || 'swipeEmpty');
  const hintBar = document.getElementById('swipeHint');
  const btnAccept = document.getElementById('btnSwipeAccept');
  const btnReject = document.getElementById('btnSwipeReject');
  const btnDetails = document.getElementById('btnSwipeDetails');

  if (!deck) return;

  let items = Array.isArray(options.items) ? options.items.slice() : [];
  let busy = false;

  function currentItem() {
    return items.length > 0 ? items[0] : null;
  }

  function renderCurrent() {
    deck.innerHTML = '';
    const item = currentItem();
    const counter = document.getElementById('swipeCounter');
    if (counter) {
      counter.textContent = `${items.length} remaining`;
    }

    if (!item) {
      if (actionsBar) actionsBar.classList.add('d-none');
      if (hintBar) hintBar.classList.add('d-none');
      if (emptyBox) emptyBox.classList.remove('d-none');
      return;
    }

    if (actionsBar) actionsBar.classList.remove('d-none');
    if (hintBar) hintBar.classList.remove('d-none');
    if (emptyBox) emptyBox.classList.add('d-none');

    // Render stacked background card (next item peeking behind)
    let nextCardEl = null;
    if (items.length > 1) {
      nextCardEl = document.createElement('div');
      nextCardEl.className = 'hs-swipe-card hs-swipe-card-next';
      nextCardEl.setAttribute('aria-hidden', 'true');
      nextCardEl.innerHTML = options.renderCard(items[1]);
      deck.appendChild(nextCardEl);
    }

    // Render active top card
    const card = document.createElement('div');
    card.className = 'hs-swipe-card hs-swipe-card-top';
    card.innerHTML = options.renderCard(item);
    // Prevent accidental native image dragging on desktop
    card.querySelectorAll('img').forEach((img) => {
      img.setAttribute('draggable', 'false');
    });
    deck.appendChild(card);

    // Ensure container matches active card height nicely
    requestAnimationFrame(() => {
      const h = card.offsetHeight;
      if (h > 200) deck.style.minHeight = (h + 18) + 'px';
    });

    attachDrag(card, nextCardEl);
  }

  function attachDrag(card, nextCardEl) {
    let startX = 0;
    let startY = 0;
    let startTime = 0;
    let currentX = 0;
    let currentY = 0;
    let dragging = false;
    let moved = false;

    const likeStamp = card.querySelector('.hs-swipe-stamp.like');
    const nopeStamp = card.querySelector('.hs-swipe-stamp.nope');

    function start(clientX, clientY, target, pointerId) {
      if (busy || target.closest('button, a')) return;
      dragging = true;
      moved = false;
      startX = clientX;
      startY = clientY;
      startTime = Date.now();
      currentX = 0;
      currentY = 0;
      card.classList.add('dragging');
      if (pointerId !== null && card.setPointerCapture) {
        try { card.setPointerCapture(pointerId); } catch {}
      }
    }

    function move(clientX, clientY) {
      if (!dragging) return;
      currentX = clientX - startX;
      currentY = (clientY - startY) * 0.25;
      if (Math.abs(currentX) > 4) moved = true;

      const rot = currentX * 0.05;
      card.style.transform = `translate3d(${currentX}px, ${currentY}px, 0) rotate(${rot}deg)`;

      const progress = Math.min(1, Math.abs(currentX) / 110);
      if (likeStamp) {
        likeStamp.style.opacity = currentX > 12 ? progress : 0;
        likeStamp.style.transform = `rotate(-12deg) scale(${0.85 + progress * 0.2})`;
      }
      if (nopeStamp) {
        nopeStamp.style.opacity = currentX < -12 ? progress : 0;
        nopeStamp.style.transform = `rotate(12deg) scale(${0.85 + progress * 0.2})`;
      }

      // Dynamic border glow feedback
      card.classList.toggle('glow-accept', currentX > 25);
      card.classList.toggle('glow-reject', currentX < -25);

      // Smoothly bring next card forward while dragging
      if (nextCardEl) {
        const scale = 0.95 + progress * 0.05;
        const ty = 14 - progress * 14;
        nextCardEl.style.transform = `translate3d(0, ${ty}px, 0) scale(${scale})`;
        nextCardEl.style.opacity = String(0.75 + progress * 0.25);
      }
    }

    function end() {
      if (!dragging) return;
      dragging = false;
      card.classList.remove('dragging', 'glow-accept', 'glow-reject');

      const elapsed = Math.max(1, Date.now() - startTime);
      const velocity = currentX / elapsed; // px per ms

      const acceptSwipe = currentX > 85 || (currentX > 35 && velocity > 0.45);
      const rejectSwipe = currentX < -85 || (currentX < -35 && velocity < -0.45);

      if (acceptSwipe) {
        triggerAction('accepted');
      } else if (rejectSwipe) {
        triggerAction('rejected');
      } else {
        card.style.transform = '';
        if (likeStamp) likeStamp.style.opacity = 0;
        if (nopeStamp) nopeStamp.style.opacity = 0;
        if (nextCardEl) {
          nextCardEl.style.transform = '';
          nextCardEl.style.opacity = '';
        }
      }
    }

    card.addEventListener('pointerdown', (e) => {
      if (e.button !== 0 && e.pointerType === 'mouse') return;
      start(e.clientX, e.clientY, e.target, e.pointerId);
    });
    card.addEventListener('pointermove', (e) => move(e.clientX, e.clientY));
    card.addEventListener('pointerup', end);
    card.addEventListener('pointercancel', end);
    card.addEventListener('dragstart', (e) => e.preventDefault());
  }

  async function triggerAction(action) {
    const item = currentItem();
    if (!item || busy) return;
    busy = true;

    const card = deck.querySelector('.hs-swipe-card-top');
    const nextCard = deck.querySelector('.hs-swipe-card-next');
    if (card) {
      const likeStamp = card.querySelector('.hs-swipe-stamp.like');
      const nopeStamp = card.querySelector('.hs-swipe-stamp.nope');
      if (action === 'accepted' && likeStamp) likeStamp.style.opacity = 1;
      if (action === 'rejected' && nopeStamp) nopeStamp.style.opacity = 1;
      card.classList.add(action === 'accepted' ? 'fly-right' : 'fly-left');
    }
    if (nextCard) {
      nextCard.style.transition = 'transform 0.28s ease, opacity 0.28s ease';
      nextCard.style.transform = 'translate3d(0, 0, 0) scale(1)';
      nextCard.style.opacity = '1';
    }

    try {
      const res = await HireSwipe.postJson(options.endpoint, {
        role: options.role,
        target_id: item.id,
        action: action
      });

      if (!res.ok) {
        HireSwipe.toast(res.message || 'Something went wrong please try again later.', 'danger');
        if (card) {
          card.classList.remove('fly-right', 'fly-left');
          card.style.transform = '';
        }
        if (nextCard) {
          nextCard.style.transform = '';
          nextCard.style.opacity = '';
        }
        busy = false;
        return;
      }

      setTimeout(() => {
        items.shift();
        renderCurrent();
        busy = false;

        if (res.matched) {
          HireSwipe.showMatchModal(res.match_message || "Both sides showed interest! Your video interview link is now ready.");
        } else if (action === 'accepted') {
          HireSwipe.toast(res.message || 'Accepted! Interest saved.', 'success');
        } else {
          HireSwipe.toast(res.message || "Declined — won't be shown again.", 'info');
        }
      }, 280);
    } catch (err) {
      HireSwipe.toast('Something went wrong please try again later.', 'danger');
      if (card) {
        card.classList.remove('fly-right', 'fly-left');
        card.style.transform = '';
      }
      busy = false;
    }
  }

  if (btnAccept) btnAccept.addEventListener('click', () => triggerAction('accepted'));
  if (btnReject) btnReject.addEventListener('click', () => triggerAction('rejected'));
  if (btnDetails && typeof options.onDetails === 'function') {
    btnDetails.addEventListener('click', () => {
      const item = currentItem();
      if (item) options.onDetails(item);
    });
  }

  // Keyboard arrows support (Left = Decline, Right = Accept)
  document.addEventListener('keydown', (e) => {
    if (e.target.closest('input, textarea, select') || document.querySelector('.modal.show')) return;
    if (e.key === 'ArrowRight') triggerAction('accepted');
    if (e.key === 'ArrowLeft') triggerAction('rejected');
  });

  renderCurrent();
};
