const path = require('path');
const MiniCssExtractPlugin = require('mini-css-extract-plugin');
const ConversionOutlineJsonPlugin = require('./webpack/config/plugins/conversion-outline-json-plugin');

// OPTIONAL: if you want dev defaults during watch without CLI flags
const isProd = process.env.NODE_ENV === 'production';

module.exports = {
  // optional but nice: remove the "mode not set" warning
  mode: isProd ? 'production' : 'development',

  entry: {
    bundle: './src/index.js',
  },

  externals: {
    // Third party dependencies that VB expects as globals
    underscore: '_',
    react: ['vendor', 'React'],
    'react-dom': ['vendor', 'ReactDOM'],
    jquery: 'jQuery',
    '@wordpress/hooks': ['vendor', 'wp', 'hooks'],
    '@wordpress/i18n': ['vendor', 'wp', 'i18n'],
  },

  module: {
    rules: [
      {
        test: /\.jsx?$/,
        exclude: /node_modules/,
        use: [
          { loader: 'thread-loader', options: { workers: -1 } },
          {
            loader: 'babel-loader',
            options: {
              compact: false,
              presets: [
                ['@babel/preset-env', { modules: false, targets: '> 5%' }],
                '@babel/preset-react',
              ],
              cacheDirectory: false,
            },
          },
        ],
      },
      {
        test: /\.s?css$/i,
        use: [
          MiniCssExtractPlugin.loader,
          { loader: 'css-loader', options: { url: false, importLoaders: 2 } },
          'sass-loader',
        ],
      },
    ],
  },

  // 🔧 IMPORTANT: teach webpack where to look for modules
  resolve: {
    extensions: ['.js', '.jsx','.json'],

    // Let imports from ../../../includes/shared/** resolve to:
    // 1) this package's node_modules
    // 2) (optionally) the plugin root's node_modules, if you ever add it back
    // 3) default resolver
    modules: [
      path.resolve(__dirname, 'node_modules'),
      path.resolve(__dirname, '../../..', 'node_modules'),
      'node_modules',
    ],

    // Belts & braces: force these to resolve to the copies in VB,
    // avoiding “duplicate React” or missing deps if root is absent.
    alias: {
      react: path.resolve(__dirname, 'node_modules/react'),
      'react-dom': path.resolve(__dirname, 'node_modules/react-dom'),
      lodash: path.resolve(__dirname, 'node_modules/lodash'),
      moment: path.resolve(__dirname, 'node_modules/moment'),
    },
  },

  output: {
    filename: 'divi-ajax-filter.js',
    chunkFilename: '[name].js',
    path: path.resolve(__dirname, 'build'),
    clean: true,
  },

  plugins: [
    new MiniCssExtractPlugin({ filename: 'style.css' }),
    new ConversionOutlineJsonPlugin(),
  ],
  stats: {
    errorDetails: true,
  },
};
