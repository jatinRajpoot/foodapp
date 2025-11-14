const API_BASE = 'backend/api';

const fallbackMenu = [
    { id: 1, name: 'Margherita Pizza', price: 12.99, category: 'pizza', image: 'img/food/p1.jpg', description: 'Classic pizza with tomato sauce, mozzarella, and basil', is_featured: 1 },
    { id: 2, name: 'Pepperoni Pizza', price: 14.99, category: 'pizza', image: 'img/category/pizza.jpg', description: 'Pizza topped with pepperoni and mozzarella cheese', is_featured: 1 },
    { id: 3, name: 'Cheeseburger', price: 9.99, category: 'burger', image: 'img/food/b1.jpg', description: 'Juicy beef burger with cheese, lettuce, and tomato', is_featured: 1 },
    { id: 4, name: 'Chicken Burger', price: 10.99, category: 'burger', image: 'img/category/burger.jpg', description: 'Grilled chicken breast with special sauce', is_featured: 0 },
    { id: 5, name: 'Club Sandwich', price: 8.99, category: 'sandwich', image: 'img/food/s1.jpg', description: 'Triple-decker sandwich with turkey, bacon, and vegetables', is_featured: 0 },
    { id: 6, name: 'Veggie Sandwich', price: 7.99, category: 'sandwich', image: 'img/category/sandwich.jpg', description: 'Fresh vegetables with hummus and sprouts', is_featured: 0 }
];

let foodData = [];
let cart = [];
const dom = {};

document.addEventListener('DOMContentLoaded', () => {
    cacheDom();
    initializeApp();
});

function cacheDom() {
    dom.cartLink = document.getElementById('cartLink');
    dom.cartModal = document.getElementById('cartModal');
    dom.closeCart = document.getElementById('closeCart');
    dom.cartItems = document.getElementById('cartItems');
    dom.cartTotal = document.getElementById('cartTotal');
    dom.cartCount = document.querySelector('.cart-count');
    dom.featuredFoods = document.getElementById('featuredFoods');
    dom.menuGrid = document.getElementById('menuFoods');
    dom.checkoutForm = document.getElementById('checkoutForm');
    dom.checkoutStatus = document.getElementById('checkoutStatus');
    dom.checkoutButton = dom.checkoutForm ? dom.checkoutForm.querySelector('button[type="submit"]') : null;
    dom.customerName = document.getElementById('customerName');
    dom.customerEmail = document.getElementById('customerEmail');
    dom.customerPhone = document.getElementById('customerPhone');
    dom.customerAddress = document.getElementById('customerAddress');
    dom.contactForm = document.getElementById('contactForm');
    dom.contactStatus = document.getElementById('contactStatus');
    dom.navToggle = document.getElementById('navToggle');
    dom.navMenu = document.getElementById('primaryNav');
    dom.navOverlay = document.getElementById('navOverlay');
    dom.viewCartBar = document.getElementById('viewCartBar');
    dom.viewCartSummary = document.getElementById('viewCartSummary');
    dom.viewCartButton = document.getElementById('viewCartButton');
}

async function initializeApp() {
    loadCartFromLocalStorage();
    await loadMenuData();
    updateCartUI();
    renderMenuSections();
    bindGlobalEvents();
    updateAddToCartButtons();
}

async function loadMenuData() {
    try {
        const response = await fetch(`${API_BASE}/menu.php`);
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        const data = await response.json();
        if (!Array.isArray(data)) {
            throw new Error('Invalid payload');
        }
        foodData = data;
    } catch (error) {
        console.warn('Falling back to static menu data', error);
        foodData = fallbackMenu;
    }
}

function renderMenuSections() {
    if (dom.featuredFoods) {
        displayFeaturedFoods();
    }
    if (dom.menuGrid) {
        displayMenuFoods();
        setupFilterButtons();
    }
}

function bindGlobalEvents() {
    if (dom.cartLink) {
        dom.cartLink.addEventListener('click', (event) => {
            event.preventDefault();
            closeNavMenu();
            openCart();
        });
    }

    if (dom.closeCart) {
        dom.closeCart.addEventListener('click', closeCartModal);
    }

    window.addEventListener('click', (event) => {
        if (event.target === dom.cartModal) {
            closeCartModal();
        }
    });

    if (dom.checkoutForm) {
        dom.checkoutForm.addEventListener('submit', handleCheckoutSubmit);
    }

    if (dom.contactForm) {
        dom.contactForm.addEventListener('submit', handleContactSubmit);
    }

    if (dom.viewCartButton) {
        dom.viewCartButton.addEventListener('click', (event) => {
            event.preventDefault();
            closeNavMenu();
            openCart();
        });
    }

    if (dom.navToggle && dom.navMenu) {
        dom.navToggle.addEventListener('click', toggleNavMenu);
    }

    if (dom.navOverlay) {
        dom.navOverlay.addEventListener('click', closeNavMenu);
    }

    if (dom.navMenu) {
        dom.navMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', closeNavMenu);
        });
    }

    window.addEventListener('resize', handleNavResize);
    document.addEventListener('keydown', handleNavKeyboard);
}

function displayFeaturedFoods() {
    dom.featuredFoods.innerHTML = '';
    const featuredItems = foodData.filter(item => Number(item.is_featured) === 1).slice(0, 3);
    const itemsToRender = featuredItems.length ? featuredItems : foodData.slice(0, 3);

    itemsToRender.forEach(food => {
        const foodCard = document.createElement('div');
        foodCard.className = 'food-card';
        foodCard.innerHTML = `
            <img src="${food.image}" alt="${food.name}">
            <div class="food-info">
                <h3>${food.name}</h3>
                <p>${food.description}</p>
                <span class="price">$${Number(food.price).toFixed(2)}</span>
                <button class="add-to-cart" data-id="${food.id}">Add to Cart</button>
            </div>
        `;
        dom.featuredFoods.appendChild(foodCard);
    });

    attachAddToCartHandlers();
}

function displayMenuFoods(category = 'all') {
    if (!dom.menuGrid) return;

    dom.menuGrid.innerHTML = '';
    const filteredFoods = category === 'all'
        ? foodData
        : foodData.filter(food => food.category === category);

    filteredFoods.forEach(food => {
        const foodCard = document.createElement('div');
        foodCard.className = 'food-card';
        foodCard.innerHTML = `
            <img src="${food.image}" alt="${food.name}">
            <div class="food-info">
                <h3>${food.name}</h3>
                <p>${food.description}</p>
                <span class="price">$${Number(food.price).toFixed(2)}</span>
                <button class="add-to-cart" data-id="${food.id}">Add to Cart</button>
            </div>
        `;
        dom.menuGrid.appendChild(foodCard);
    });

    attachAddToCartHandlers();
}

function attachAddToCartHandlers() {
    document.querySelectorAll('.add-to-cart').forEach(button => {
        button.addEventListener('click', function () {
            const foodId = parseInt(this.getAttribute('data-id'), 10);
            addToCart(foodId);
        });
    });
    updateAddToCartButtons();
}

function setupFilterButtons() {
    const filterButtons = document.querySelectorAll('.filter-btn');
    if (!filterButtons.length) return;

    filterButtons.forEach(button => {
        button.addEventListener('click', function () {
            filterButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            const category = this.getAttribute('data-category');
            displayMenuFoods(category);
        });
    });
}

function addToCart(foodId) {
    const food = foodData.find(item => Number(item.id) === Number(foodId));

    if (food) {
        const existingItem = cart.find(item => Number(item.id) === Number(foodId));
        let newQuantity;

        if (existingItem) {
            existingItem.quantity += 1;
            newQuantity = existingItem.quantity;
        } else {
            cart.push({
                id: food.id,
                name: food.name,
                price: Number(food.price),
                image: food.image,
                quantity: 1
            });
            newQuantity = 1;
        }

        saveCartToLocalStorage();
        updateCartUI();
        updateAddToCartButtons();
    }
}

function removeFromCart(foodId) {
    cart = cart.filter(item => Number(item.id) !== Number(foodId));
    saveCartToLocalStorage();
    updateCartUI();
}

function updateQuantity(foodId, change) {
    const item = cart.find(item => Number(item.id) === Number(foodId));
    if (!item) return;

    item.quantity += change;
    if (item.quantity <= 0) {
        removeFromCart(foodId);
    } else {
        saveCartToLocalStorage();
        updateCartUI();
    }
}

function updateCartUI() {
    if (!dom.cartItems || !dom.cartTotal || !dom.cartCount) return;

    const totalItems = cart.reduce((total, item) => total + item.quantity, 0);
    dom.cartCount.textContent = totalItems;

    if (cart.length === 0) {
        dom.cartItems.innerHTML = '<p class="empty-cart-message">Your cart is empty</p>';
        dom.cartTotal.textContent = '0.00';
        updateViewCartBar(totalItems, 0);
        return;
    }

    dom.cartItems.innerHTML = '';
    let total = 0;

    cart.forEach(item => {
        const itemTotal = item.price * item.quantity;
        total += itemTotal;

        const cartItem = document.createElement('div');
        cartItem.className = 'cart-item';
        cartItem.innerHTML = `
            <div class="item-info">
                <h4>${item.name}</h4>
                <p class="item-price">$${item.price.toFixed(2)} each</p>
            </div>
            <div class="cart-item-footer">
                <div class="item-quantity">
                    <button class="quantity-btn minus" data-id="${item.id}">-</button>
                    <span class="quantity">${item.quantity}</span>
                    <button class="quantity-btn plus" data-id="${item.id}">+</button>
                </div>
                <p class="item-total">Subtotal: $${itemTotal.toFixed(2)}</p>
                <button class="remove-item" data-id="${item.id}" aria-label="Remove ${item.name} from cart">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `;

        dom.cartItems.appendChild(cartItem);
    });

    dom.cartTotal.textContent = total.toFixed(2);

    dom.cartItems.querySelectorAll('.quantity-btn.minus').forEach(button => {
        button.addEventListener('click', function () {
            const foodId = parseInt(this.getAttribute('data-id'), 10);
            updateQuantity(foodId, -1);
        });
    });

    dom.cartItems.querySelectorAll('.quantity-btn.plus').forEach(button => {
        button.addEventListener('click', function () {
            const foodId = parseInt(this.getAttribute('data-id'), 10);
            updateQuantity(foodId, 1);
        });
    });

    dom.cartItems.querySelectorAll('.remove-item').forEach(button => {
        button.addEventListener('click', function () {
            const foodId = parseInt(this.getAttribute('data-id'), 10);
            removeFromCart(foodId);
        });
    });

    updateAddToCartButtons();
    updateViewCartBar(totalItems, total);
}

function openCart() {
    if (!dom.cartModal) return;
    resetCheckoutFeedback();
    dom.cartModal.style.display = 'flex';
}

function closeCartModal() {
    if (!dom.cartModal) return;
    dom.cartModal.style.display = 'none';
}

async function handleCheckoutSubmit(event) {
    event.preventDefault();

    if (cart.length === 0) {
        showCheckoutStatus('Your cart is empty. Add a few meals first!', 'error');
        return;
    }

    const payload = {
        customer: {
            name: dom.customerName.value.trim(),
            email: dom.customerEmail.value.trim(),
            phone: dom.customerPhone.value.trim(),
            address: dom.customerAddress.value.trim(),
        },
        items: cart.map(item => ({
            id: item.id,
            name: item.name,
            price: item.price,
            quantity: item.quantity,
        }))
    };

    if (!payload.customer.name || !payload.customer.email || !payload.customer.phone || !payload.customer.address) {
        showCheckoutStatus('Please fill in all delivery details.', 'error');
        return;
    }

    setCheckoutSubmitting(true);
    showCheckoutStatus('Placing your order...', 'info');

    try {
        const response = await fetch(`${API_BASE}/order.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const data = await response.json();
        if (!response.ok || !data.success) {
            throw new Error(data.error || 'Unable to place the order.');
        }

        showCheckoutStatus('Order placed successfully! We are preparing your food.', 'success');
        generateBillPreview(data.order);
        cart = [];
        saveCartToLocalStorage();
        updateCartUI();
        dom.checkoutForm.reset();
    } catch (error) {
        showCheckoutStatus(error.message, 'error');
    } finally {
        setCheckoutSubmitting(false);
    }
}

function showCheckoutStatus(message, type) {
    if (!dom.checkoutStatus) return;
    dom.checkoutStatus.textContent = message;
    dom.checkoutStatus.className = `status-message ${type}`;
}

function resetCheckoutFeedback() {
    if (!dom.checkoutStatus) return;
    dom.checkoutStatus.textContent = '';
    dom.checkoutStatus.className = 'status-message';
}

function setCheckoutSubmitting(isSubmitting) {
    if (!dom.checkoutButton) return;
    dom.checkoutButton.disabled = isSubmitting;
    dom.checkoutButton.textContent = isSubmitting ? 'Processing...' : 'Place Secure Order';
}

async function handleContactSubmit(event) {
    event.preventDefault();

    const formData = {
        name: event.target.name.value.trim(),
        email: event.target.email.value.trim(),
        message: event.target.message.value.trim(),
    };

    if (!formData.name || !formData.email || !formData.message) {
        updateContactStatus('All fields are required.', 'error');
        return;
    }

    updateContactStatus('Sending...', 'info');

    try {
        const response = await fetch(`${API_BASE}/contact.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(formData)
        });
        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.error || 'Unable to send message.');
        }

        updateContactStatus('Thanks for reaching out! We will respond shortly.', 'success');
        event.target.reset();
    } catch (error) {
        updateContactStatus(error.message, 'error');
    }
}

function updateContactStatus(message, type) {
    if (!dom.contactStatus) return;
    dom.contactStatus.textContent = message;
    dom.contactStatus.className = `form-status ${type}`;
}

function generateBillPreview(order) {
    const createdAt = order.created_at ? new Date(order.created_at) : new Date();
    const items = order.items || [];
    const total = order.total || items.reduce((sum, item) => sum + (item.price * item.quantity), 0);

    let billContent = `
=====================================
          TASTEPOINT
      ORDER RECEIPT & BILL
=====================================

Order #: ${order.id || 'N/A'}
Date: ${createdAt.toLocaleString()}

Items:
-------------------------------------
`;

    items.forEach(item => {
        const itemTotal = (item.price * item.quantity).toFixed(2);
        billContent += `${item.name}
  Price: $${Number(item.price).toFixed(2)} x ${item.quantity} = $${itemTotal}
-------------------------------------
`;
    });

    billContent += `
Total Amount: $${Number(total).toFixed(2)}

Delivery To: ${order.customer ? order.customer.name : 'Customer'}
Address: ${order.customer ? order.customer.address : 'N/A'}

=====================================
    Thank you for your order!
  Visit us again at TastePoint
=====================================
`;

    showBillPreview(billContent, order);
}

function showBillPreview(billContent, order) {
    let billModal = document.getElementById('billModal');
    if (!billModal) {
        billModal = document.createElement('div');
        billModal.id = 'billModal';
        billModal.className = 'cart-modal bill-modal';
        billModal.innerHTML = `
            <div class="cart-content" style="width: 90%; max-width: 700px;">
                <div class="cart-header">
                    <h2>Order Bill Preview</h2>
                    <span class="close-btn" id="closeBill">&times;</span>
                </div>
                <div class="cart-body" style="padding: 20px;">
                    <div id="billPreview" style="white-space: pre-wrap; font-family: monospace; background: #f8f9fa; padding: 20px; border-radius: 5px; margin-bottom: 20px; max-height: 400px; overflow-y: auto;"></div>
                    <div class="cart-footer" style="display: flex; gap: 10px; justify-content: center;">
                        <button class="btn-primary" id="downloadTxt" style="background: #28a745;">Download as TXT</button>
                        <button class="btn-primary" id="downloadPdf" style="background: #dc3545;">Download as PDF</button>
                        <button class="btn-primary" id="closeBillBtn">Close</button>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(billModal);

        window.addEventListener('click', function (event) {
            if (event.target === billModal) {
                billModal.style.display = 'none';
            }
        });
    }

    document.getElementById('billPreview').textContent = billContent;
    document.getElementById('closeBill').onclick = () => billModal.style.display = 'none';
    document.getElementById('closeBillBtn').onclick = () => billModal.style.display = 'none';
    document.getElementById('downloadTxt').onclick = () => downloadBillAsTxt(billContent, order);
    document.getElementById('downloadPdf').onclick = () => downloadBillAsPdf(billContent);
    billModal.style.display = 'flex';
}

function downloadBillAsTxt(billContent, order) {
    const blob = new Blob([billContent], { type: 'text/plain' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `tastepoint-bill-${order.id || Date.now()}.txt`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}

function downloadBillAsPdf(billContent) {
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
        <head>
            <title>TastePoint Bill</title>
            <style>
                body { font-family: monospace; margin: 20px; }
                pre { white-space: pre-wrap; }
            </style>
        </head>
        <body>
            <pre>${billContent}</pre>
            <script>
                window.onload = function() {
                    window.print();
                }
            </script>
        </body>
        </html>
    `);
    printWindow.document.close();
}

function saveCartToLocalStorage() {
    localStorage.setItem('cart', JSON.stringify(cart));
}

function loadCartFromLocalStorage() {
    const savedCart = localStorage.getItem('cart');
    if (savedCart) {
        try {
            cart = JSON.parse(savedCart) || [];
        } catch (error) {
            cart = [];
        }
    }
}

function toggleNavMenu() {
    const shouldOpen = !document.body.classList.contains('nav-open');
    setNavMenuState(shouldOpen);
}

function closeNavMenu() {
    setNavMenuState(false);
}

function setNavMenuState(isOpen) {
    if (!dom.navMenu || !dom.navToggle) return;
    document.body.classList.toggle('nav-open', isOpen);
    dom.navMenu.classList.toggle('open', isOpen);
    dom.navToggle.classList.toggle('active', isOpen);
    dom.navToggle.setAttribute('aria-expanded', String(isOpen));
    if (dom.navOverlay) {
        dom.navOverlay.classList.toggle('active', isOpen);
    }
}

function handleNavResize() {
    if (window.innerWidth > 900) {
        closeNavMenu();
    }
}

function handleNavKeyboard(event) {
    if (event.key === 'Escape' && document.body.classList.contains('nav-open')) {
        closeNavMenu();
    }
}

function getCartQuantity(foodId) {
    const item = cart.find(cartItem => Number(cartItem.id) === Number(foodId));
    return item ? item.quantity : 0;
}

function updateAddToCartButtons() {
    document.querySelectorAll('.add-to-cart').forEach(button => {
        const foodId = parseInt(button.getAttribute('data-id'), 10);
        const quantity = getCartQuantity(foodId);

        if (quantity > 0) {
            button.textContent = `In Cart (${quantity})`;
            button.classList.add('in-cart');
        } else {
            button.textContent = 'Add to Cart';
            button.classList.remove('in-cart');
        }
    });
}

function updateViewCartBar(totalItems = 0, totalAmount = 0) {
    if (!dom.viewCartBar || !dom.viewCartSummary || !dom.viewCartButton) return;
    if (!cart.length) {
        dom.viewCartBar.classList.remove('visible');
        dom.viewCartSummary.textContent = 'Cart is empty';
        return;
    }

    dom.viewCartSummary.textContent = `${totalItems} item${totalItems === 1 ? '' : 's'} • $${totalAmount.toFixed(2)}`;
    dom.viewCartBar.classList.add('visible');
}