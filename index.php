<?php
// index.php
$userId = isset($_GET['id']) ? $_GET['id'] : null;
if (!$userId) {
    die("❌ Foydalanuvchi ID berilmagan! URL oxirida ?id=XXXX bo‘lishi shart.");
}
?>
<!DOCTYPE html>
<html lang="uz">
<head>
  <meta charset="UTF-8">
  <title>🍔 Fast Food MiniApp</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    body { margin:0; font-family:'Segoe UI',sans-serif; background:#f7f9fc; }
    header { background:#ff5722; color:white; text-align:center; padding:15px; font-size:22px; font-weight:bold; box-shadow:0 2px 6px rgba(0,0,0,0.2); }
    main { padding:15px; padding-bottom:80px; }

    #searchBox { width:100%; padding:10px; margin-bottom:10px; border:1px solid #ccc; border-radius:8px; font-size:14px; }
    #filters { display:flex; gap:10px; margin-bottom:12px; overflow-x:auto; }
    #filters button { flex:1; border:none; padding:8px; border-radius:20px; cursor:pointer; background:#eee; white-space:nowrap; }
    #filters button.active { background:#ff5722; color:white; }

    .product { background:white; margin:12px 0; border-radius:14px; box-shadow:0 2px 8px rgba(0,0,0,0.1); overflow:hidden; position:relative; }
    .product img { width:100%; max-height:160px; object-fit:cover; }
    .product-content { padding:12px; text-align:center; }
    .product h3 { margin:5px 0; font-size:18px; }
    .product p { margin:2px 0; font-size:14px; color:#555; }

    .actions { display:flex; justify-content:center; gap:6px; margin-top:8px; }
    .btn { border:none; border-radius:8px; padding:6px 12px; font-size:16px; cursor:pointer; color:white; }
    .plus { background:#4caf50; }
    .minus { background:#f44336; }

    .qty-badge { background:#ff5722; color:white; padding:3px 8px; border-radius:12px; font-size:14px; margin-top:6px; display:inline-block; }

    .cart-item { background:white; margin:6px 0; padding:12px; border-radius:10px; display:flex; justify-content:space-between; box-shadow:0 2px 6px rgba(0,0,0,0.1); }
    .total { margin-top:15px; font-size:18px; font-weight:bold; text-align:right; }
    .order-btn, .clear-btn { width:100%; padding:12px; margin-top:10px; border:none; border-radius:12px; font-size:16px; cursor:pointer; }
    .order-btn { background:#4caf50; color:white; }
    .clear-btn { background:#f44336; color:white; }

    #tabs { display:flex; position:fixed; bottom:0; left:0; right:0; border-top:1px solid #ddd; background:white; box-shadow:0 -2px 6px rgba(0,0,0,0.1); }
    #tabs button { flex:1; border:none; background:none; padding:12px; font-size:14px; cursor:pointer; color:#666; }
    #tabs button.active { color:#ff5722; font-weight:bold; }
    .hidden { display:none; }
  </style>
</head>
<body>
  <header>🍔 Fast Food</header>

  <main>
    <!-- MENYU -->
    <section id="MENU">
      <input type="text" id="searchBox" placeholder="🔍 Qidiruv...">
      <div id="filters"></div>
      <div id="menuList"></div>
    </section>

    <!-- CART -->
    <section id="CART" class="hidden">
      <h2>🛒 Savatcha</h2>
      <div id="cartList"></div>
      <p class="total">Jami: <span id="total">0</span> so‘m</p>
      <button class="order-btn" onclick="sendOrder()">✅ Buyurtma berish</button>
      <button class="clear-btn" onclick="clearCart()">🗑️ Savatni bo‘shatish</button>
    </section>
  </main>

  <!-- Tabs -->
  <div id="tabs">
    <button onclick="showTab('MENU',this)" class="active">📋 Menyu</button>
    <button onclick="showTab('CART',this)">🛒 Savat</button>
  </div>

  <script>
    const userId = "<?= $userId ?>";
    let cart = {}, products = [];

    fetch("menu.json").then(r=>r.json()).then(data=>{
      products=data;
      renderCategories();
      renderMenu(products);
    });  

    // Kategoriyalar
    function renderCategories(){
      let cats = ["Barchasi", ...new Set(products.map(p=>p.category))];
      let fdiv=document.getElementById("filters");
      fdiv.innerHTML="";
      cats.forEach((c,i)=>{
        let b=document.createElement("button");
        b.innerText=c;
        if(i==0) b.classList.add("active");
        b.onclick=()=>filterCategory(c,b);
        fdiv.appendChild(b);
      });
    }

    // Menyu
    function renderMenu(list){
      const div=document.getElementById("menuList");
      div.innerHTML="";
      list.forEach(p=>{
        let qty=cart[p.name]?.qty||0;
        div.innerHTML+=`
          <div class="product">
            <img src="${p.image}">
            <div class="product-content">
              <h3>${p.name}</h3>
              <p>${p.desc||""}</p>
              <p class="price">${p.price} so‘m</p>
              <div class="actions">
                <button class="btn minus" onclick="changeQty('${p.name}',${p.price},-1)">➖</button>
                <span class="qty-badge">${qty}</span>
                <button class="btn plus" onclick="changeQty('${p.name}',${p.price},1)">➕</button>
              </div>
            </div>
          </div>`;
      });
    }

    function filterCategory(cat,btn){
      document.querySelectorAll("#filters button").forEach(b=>b.classList.remove("active"));
      btn.classList.add("active");
      if(cat=="Barchasi") renderMenu(products);
      else renderMenu(products.filter(p=>p.category==cat));
    }

    document.getElementById("searchBox").addEventListener("input",e=>{
      let q=e.target.value.toLowerCase();
      renderMenu(products.filter(p=>p.name.toLowerCase().includes(q)));
    });

    function changeQty(name,price,delta){
      if(!cart[name]) cart[name]={qty:0,price};
      cart[name].qty+=delta;
      if(cart[name].qty<=0) delete cart[name];
      renderMenu(products);
      renderCart();
    }

    function renderCart(){
      let div=document.getElementById("cartList");
      div.innerHTML="";
      let total=0;
      for(let n in cart){
        let item=cart[n];
        total+=item.qty*item.price;
        div.innerHTML+=`<div class="cart-item">${n} x${item.qty} <b>${item.qty*item.price} so‘m</b></div>`;
      }
      document.getElementById("total").innerText=total;
    }

    function clearCart(){ cart={}; renderMenu(products); renderCart(); }

    function sendOrder(){
      if(Object.keys(cart).length==0){ alert("❌ Savatcha bo‘sh!"); return; }
      let order={id:userId,cart:cart};
      fetch("api.php",{
        method:"POST",headers:{"Content-Type":"application/json"},
        body:JSON.stringify(order)
      }).then(r=>r.text()).then(res=>{
        alert(res);
        clearCart();
      }).catch(e=>alert("Xatolik: "+e));
    }

    function showTab(id,btn){
      document.querySelectorAll("main section").forEach(s=>s.classList.add("hidden"));
      document.getElementById(id).classList.remove("hidden");
      document.querySelectorAll("#tabs button").forEach(b=>b.classList.remove("active"));
      btn.classList.add("active");
    }
  </script>
</body>
</html>
