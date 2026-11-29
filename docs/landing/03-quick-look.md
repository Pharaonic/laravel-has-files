---
view: components.packages.quick-look
title: A quick look
subtitle: Declare the fileables once, then save and manage files through the model.
file: app/Models/Product.php
language: php
code: |
  public function fileables(): array
  {
      return [
          File::make('cover')->images()->thumbnail(width: 400),
          File::make('gallery')->images()->multiple()->maxFiles(20)->convert('webp'),
      ];
  }

  $product = Product::create(['name' => 'Laptop', 'cover' => $cover, 'gallery' => $photos]);

  $product->file('cover')->url;
  $product->file('gallery')->add($photo, position: 1);
  $product->file('gallery')->active()->get();
---
