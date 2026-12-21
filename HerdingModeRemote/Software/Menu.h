#ifndef MENU_H
#define MENU_H

#include <cstdint>
#include <string>
#include <vector>

#include "HerdingMode.h"
#include "./network/wifi_module.h"
namespace nw = network;

namespace software{
    class Menu{
        private:
            const std::vector<HerdingMode> options_;
            std::size_t GetSelection() const;
            void HighlightSelection(std::uint32_t column, std::uint32_t page) const;
        public:
            explicit Menu(std::vector<HerdingMode>& options);
            ~Menu() = default;
            void ShowOptions() const;
            void Select(nw::WifiModule& wifi_module) const;
    };
}
#endif