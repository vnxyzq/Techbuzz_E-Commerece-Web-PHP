async function syncCartBadge() {
  try {
    const res = await apiRequest('/cart/get.php');
    const count = Number(res.data?.count || 0);
    localStorage.setItem('tb_cart_count', String(count));
    localStorage.setItem('tb_cart_cache', JSON.stringify(res.data || {}));
    const badge = document.getElementById('cart-count-badge');
    if (badge) badge.textContent = String(count);
    return res.data;
  } catch (_) {
    return null;
  }
}

async function addToCart(productId, quantity = 1) {
  const res = await apiRequest('/cart/add.php', {
    method: 'POST',
    body: { product_id: Number(productId), quantity: Number(quantity) },
  });
  localStorage.setItem('tb_cart_count', String(res.data?.count || 0));
  localStorage.setItem('tb_cart_cache', JSON.stringify(res.data || {}));
  const badge = document.getElementById('cart-count-badge');
  if (badge) badge.textContent = String(res.data?.count || 0);
  showToast('Added to cart', 'success');
  return res.data;
}

async function updateCartQty(productId, quantity) {
  const res = await apiRequest('/cart/update.php', {
    method: 'POST',
    body: { product_id: Number(productId), quantity: Number(quantity) },
  });
  localStorage.setItem('tb_cart_count', String(res.data?.count || 0));
  localStorage.setItem('tb_cart_cache', JSON.stringify(res.data || {}));
  const badge = document.getElementById('cart-count-badge');
  if (badge) badge.textContent = String(res.data?.count || 0);
  return res.data;
}

async function removeCartItem(productId) {
  const res = await apiRequest('/cart/remove.php', {
    method: 'POST',
    body: { product_id: Number(productId) },
  });
  localStorage.setItem('tb_cart_count', String(res.data?.count || 0));
  localStorage.setItem('tb_cart_cache', JSON.stringify(res.data || {}));
  const badge = document.getElementById('cart-count-badge');
  if (badge) badge.textContent = String(res.data?.count || 0);
  return res.data;
}
