let allProducts = [];
let currentPage = 1;
const PAGE_SIZE = 6;

function stockBadge(stock) {
  if (stock <= 0) return '<span class="badge bg-danger">Out of Stock</span>';
  if (stock < 5) return `<span class="badge badge-gold">Low Stock (${stock})</span>`;
  return `<span class="badge bg-dark">In Stock (${stock})</span>`;
}

function discountPercent(regularPrice, salePrice) {
  const r = Number(regularPrice);
  const s = Number(salePrice);
  if (!(r > 0) || !(s > 0) || s >= r) return 0;
  return Math.round((1 - s / r) * 100);
}

function priceBlockHTML(p) {
  const onSale = Boolean(p.is_on_sale);
  if (!onSale) {
    return `<div class="fw-bold mb-3" style="color:#C9A962;">${formatPHP(p.price)}</div>`;
  }
  return `
    <div class="fw-bold mb-3 d-flex align-items-baseline flex-wrap gap-1">
      <span class="sale-price-tag">${formatPHP(p.effective_price)}</span>
      <span class="old-price-tag">${formatPHP(p.price)}</span>
    </div>
  `;
}

function productCardHTML(p) {
  const out = Number(p.stock_quantity) <= 0;
  const onSale = Boolean(p.is_on_sale);
  const pct = onSale ? discountPercent(p.price, p.effective_price) : 0;

  return `
    <div class="col-md-6 col-lg-4" data-aos="fade-up">
      <div class="card-tb h-100 d-flex flex-column">
        <div class="product-img-wrap" style="position:relative;">
          ${onSale ? `<span class="sale-ribbon"><i class="fa-solid fa-tag"></i>${pct > 0 ? `-${pct}%` : 'SALE'}</span>` : ''}
          <img src="${p.image_url}" alt="${p.name}">
        </div>
        <div class="p-3 d-flex flex-column flex-grow-1">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="small text-muted text-uppercase">${p.category_name || ''}</span>
            ${stockBadge(Number(p.stock_quantity))}
          </div>
          <h5 class="mb-1">${p.name}</h5>
          ${priceBlockHTML(p)}
          <div class="mt-auto d-flex gap-2">
            <a href="product.html?id=${p.id}" class="btn-tb-outline flex-fill text-center text-decoration-none">View Details</a>
            <button class="btn-tb flex-fill" ${out ? 'disabled' : ''} onclick="handleQuickAdd(${p.id})">
              ${out ? 'Out of Stock' : 'Add to Cart'}
            </button>
          </div>
        </div>
      </div>
    </div>
  `;
}

async function handleQuickAdd(id) {
  try {
    await addToCart(id, 1);
  } catch (err) {
    showToast(err.message || 'Could not add to cart', 'error');
  }
}

async function loadCategoriesFilter() {
  const sel = document.getElementById('filter-category');
  if (!sel) return;
  const res = await apiRequest('/categories/list.php');
  const cats = res.data?.categories || [];
  sel.innerHTML = '<option value="all">All Categories</option>' + cats.map(c => `<option value="${c.slug}">${c.name}</option>`).join('');
  const params = new URLSearchParams(window.location.search);
  const qCat = params.get('category');
  if (qCat) sel.value = qCat;
}

async function loadShopProducts() {
  const params = new URLSearchParams(window.location.search);
  const searchInput = document.getElementById('filter-search');
  const catSelect = document.getElementById('filter-category');
  const sortSelect = document.getElementById('filter-sort');

  if (searchInput && params.has('search') && !searchInput.dataset.init) {
    searchInput.value = params.get('search');
    searchInput.dataset.init = '1';
  }

  const query = new URLSearchParams();
  const s = searchInput ? searchInput.value.trim() : (params.get('search') || '');
  const c = catSelect ? catSelect.value : (params.get('category') || 'all');
  const sort = sortSelect ? sortSelect.value : (params.get('sort') || '');

  if (s) query.set('search', s);
  if (c && c !== 'all') query.set('category', c);
  if (sort) query.set('sort', sort);

  const grid = document.getElementById('shop-grid');
  const pag = document.getElementById('shop-pagination');
  if (!grid) return;

  grid.innerHTML = '<div class="col-12 text-center py-5">Loading products...</div>';
  const res = await apiRequest('/products/list.php?' + query.toString());
  allProducts = res.data?.products || [];
  currentPage = 1;
  renderShopPage();
}

function renderShopPage() {
  const grid = document.getElementById('shop-grid');
  const pag = document.getElementById('shop-pagination');
  if (!grid) return;

  if (allProducts.length === 0) {
    grid.innerHTML = '<div class="col-12 text-center py-5"><h4 class="mb-2">No products found</h4><p class="text-muted">Try adjusting your search or category filter.</p></div>';
    if (pag) pag.innerHTML = '';
    return;
  }

  const totalPages = Math.ceil(allProducts.length / PAGE_SIZE);
  const start = (currentPage - 1) * PAGE_SIZE;
  const slice = allProducts.slice(start, start + PAGE_SIZE);
  grid.innerHTML = slice.map(productCardHTML).join('');
  if (typeof AOS !== 'undefined') AOS.refresh();

  if (pag) {
    let html = '';
    for (let i = 1; i <= totalPages; i++) {
      html += `<button class="btn btn-sm ${i === currentPage ? 'btn-tb' : 'btn-tb-outline'}" onclick="goShopPage(${i})">${i}</button>`;
    }
    pag.innerHTML = html;
  }
}

function goShopPage(p) {
  currentPage = p;
  renderShopPage();
  window.scrollTo({ top: 0, behavior: 'smooth' });
}