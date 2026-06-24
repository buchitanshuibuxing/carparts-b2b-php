# CarParts B2B - PHP 版本

汽车配件管理系统，PHP + MySQL 版本，支持宝塔面板一键部署。

## 功能

- ✅ 配件管理（CRUD + 百度翻译）
- ✅ 库存管理（库存预警）
- ✅ 订单管理（统计）
- ✅ 客户管理
- ✅ 供应商管理
- ✅ 报价单管理
- ✅ 素材管理（图片上传）
- ✅ 待办事项（用户隔离）
- ✅ 系统设置
- ✅ 系统监控

## 安装步骤

### 1. 上传文件

将所有文件上传到网站根目录

### 2. 设置运行目录

宝塔 → 网站 → 设置 → 网站目录 → 运行目录改为 `/public`

### 3. 配置伪静态

宝塔 → 网站 → 设置 → 伪静态 → 选择 Laravel

### 4. 创建数据库

宝塔 → 数据库 → 添加数据库

### 5. 访问安装

打开浏览器访问 `http://你的IP/`

## 默认账号

- 用户名：admin
- 密码：admin123

## 环境要求

- PHP 8.0+
- MySQL 5.7+
- PHP 扩展：pdo, pdo_mysql, json, mbstring, curl

## 目录结构

```
├── app/Controllers/     # 控制器
├── config/              # 配置文件
├── database/migrations/ # 数据库迁移
├── public/              # 网站根目录
│   ├── assets/          # 前端资源
│   ├── uploads/         # 上传文件
│   └── index.php        # 入口文件
├── routes/              # 路由定义
└── install.php          # 安装脚本
```
